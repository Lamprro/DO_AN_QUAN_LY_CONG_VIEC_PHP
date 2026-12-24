<?php

namespace App\Services\Integration;

use App\Enums\IntegrationProvider;
use App\Enums\IntegrationStatus;
use App\Jobs\SyncGoogleCalendar;
use App\Models\CalendarEvent;
use App\Models\IntegrationConnection;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * One-way sync: a user's own events in this app -> their primary Google Calendar.
 * The Google event id is our UUID without dashes, so nothing extra is stored per event.
 */
class GoogleCalendarService
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const EVENTS_URL = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';

    private const SCOPE = 'https://www.googleapis.com/auth/calendar.events';

    public function configured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function connection(string $userId): ?IntegrationConnection
    {
        return IntegrationConnection::where('user_id', $userId)->where('provider', IntegrationProvider::GOOGLE_CALENDAR)->first();
    }

    public function active(string $userId): bool
    {
        return $this->connection($userId)?->status === IntegrationStatus::ACTIVE;
    }

    public function authorizationUrl(string $state): string
    {
        abort_unless($this->configured(), 503, 'Chưa cấu hình GOOGLE_CLIENT_ID và GOOGLE_CLIENT_SECRET.');

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => route('settings.google.callback'),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]);
    }

    /** @return int number of upcoming events queued */
    public function connect(User $user, string $code): int
    {
        try {
            $response = $this->token(['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => route('settings.google.callback')]);
        } catch (ConnectionException) {
            $response = null;
        }
        if (! $response?->successful() || ! $response->json('refresh_token')) {
            throw ValidationException::withMessages(['google' => 'Google không cấp quyền truy cập lịch. Hãy kết nối lại.'])
                ->redirectTo(route('settings.edit'));
        }
        $connection = $this->connection($user->id) ?? new IntegrationConnection(['user_id' => $user->id, 'provider' => IntegrationProvider::GOOGLE_CALENDAR]);
        $connection->fill([
            'account_ref' => 'primary',
            'scopes' => [self::SCOPE],
            'status' => IntegrationStatus::ACTIVE,
            'credentials_encrypted' => $response->json(),
            'expires_at' => now()->addSeconds((int) $response->json('expires_in')),
        ])->save();

        return $this->syncUpcoming($user);
    }

    /** Events already on Google stay there. */
    public function disconnect(User $user): void
    {
        $this->connection($user->id)?->delete();
    }

    public function syncUpcoming(User $user): int
    {
        return CalendarEvent::where('user_id', $user->id)->where('ends_at', '>', now())->get()
            ->each(fn (CalendarEvent $event) => $this->queue($event))->count();
    }

    /** Called for every saved/deleted calendar row (AppServiceProvider). */
    public function queue(CalendarEvent $event): void
    {
        if (! $event->status->isProposalOnly() && $this->active($event->user_id)) {
            SyncGoogleCalendar::dispatch($event->user_id, $event->id);
        }
    }

    public function push(string $userId, string $eventId): void
    {
        $connection = $this->connection($userId);
        $token = $connection?->status === IntegrationStatus::ACTIVE ? $this->accessToken($connection) : null;
        if (! $token) {
            return;
        }
        $http = $this->http()->withToken($token);
        $url = self::EVENTS_URL.'/'.str_replace('-', '', $eventId);
        $event = CalendarEvent::find($eventId);
        if (! $event || $event->status->value === 'cancelled') {
            $response = $http->delete($url);
            if (! in_array($response->status(), [404, 410], true)) {
                $this->assertAccepted($connection, $response);
            }

            return;
        }
        $payload = $this->payload($event);
        $response = $http->put($url, $payload);
        if ($response->status() === 404) {
            $response = $http->post(self::EVENTS_URL, ['id' => str_replace('-', '', $eventId)] + $payload);
        }
        $this->assertAccepted($connection, $response);
    }

    /** A 401 means the token was revoked early: the job's next attempt refreshes it or marks the connection expired. */
    private function assertAccepted(IntegrationConnection $connection, Response $response): void
    {
        if ($response->status() === 401) {
            $connection->update(['expires_at' => null]);
        }
        $response->throw();
    }

    private function payload(CalendarEvent $event): array
    {
        $time = fn ($at) => $event->all_day
            ? ['date' => $at->setTimezone($event->timezone)->format('Y-m-d')]
            : ['dateTime' => $at->toRfc3339String(), 'timeZone' => $event->timezone];

        return [
            'summary' => $event->title,
            'description' => (string) $event->description,
            'start' => $time($event->starts_at),
            'end' => $time($event->ends_at),
            'transparency' => $event->is_busy ? 'opaque' : 'transparent',
            'status' => 'confirmed',
        ];
    }

    /** Null when the user revoked access; the settings page then asks to connect again. */
    private function accessToken(IntegrationConnection $connection): ?string
    {
        $credentials = $connection->credentials_encrypted;
        if ($connection->expires_at?->gt(now()->addMinute())) {
            return $credentials['access_token'];
        }
        $response = $this->token(['grant_type' => 'refresh_token', 'refresh_token' => $credentials['refresh_token']]);
        if ($response->json('error') === 'invalid_grant') {
            $connection->update(['status' => IntegrationStatus::EXPIRED]);

            return null;
        }
        $response->throw();
        $connection->update([
            'credentials_encrypted' => array_replace($credentials, $response->json()),
            'expires_at' => now()->addSeconds((int) $response->json('expires_in')),
        ]);

        return $response->json('access_token');
    }

    private function token(array $data)
    {
        return $this->http()->asForm()->post(self::TOKEN_URL, $data + [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
        ]);
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(5)->timeout(15);
    }
}
