<?php

declare(strict_types=1);

namespace Newsman\Sdk\Model;

/**
 * One newsletter of a list, as newsletter.all returns it, with its figures.
 *
 *     $newsletters = Newsletter::listFromArray($newsman->newsletter()->all($listId, ['days' => 30]));
 */
final class Newsletter extends Model
{
    public const STATUS_CANCELLED = -1;

    /** Created, not confirmed for sending yet. */
    public const STATUS_NEW = 0;

    public const STATUS_CONFIRMED = 1;

    public const STATUS_SENDING = 2;

    public const STATUS_PAUSED = 3;

    public const STATUS_RESUMED = 4;

    /** Sent to everybody. */
    public const STATUS_SENT = 5;

    public function getId(): string
    {
        return $this->string('newsletter_id');
    }

    public function getSubject(): string
    {
        return $this->string('subject');
    }

    /**
     * One of the STATUS_ constants.
     */
    public function getStatus(): int
    {
        return $this->int('status');
    }

    /**
     * True when the newsletter went out to everybody.
     */
    public function isSent(): bool
    {
        return self::STATUS_SENT === $this->getStatus();
    }

    /**
     * True while the newsletter is going out (sending, or sending again after a pause).
     */
    public function isSending(): bool
    {
        return in_array($this->getStatus(), [self::STATUS_SENDING, self::STATUS_RESUMED], true);
    }

    /**
     * When it was created ("2026-12-05 21:59:45"), in the time zone of the NewsMAN account.
     */
    public function getCreateDate(): string
    {
        return $this->string('create_date');
    }

    /**
     * When the sending started; empty while it has not.
     */
    public function getSendDate(): string
    {
        return $this->string('send_date');
    }

    /**
     * The segments it is sent to, as segment id => segment name. Empty when it goes to the whole list.
     *
     * @return array<string, string>
     */
    public function getSegments(): array
    {
        return $this->segments('segments');
    }

    /**
     * The segments left out, as segment id => segment name.
     *
     * @return array<string, string>
     */
    public function getSkippedSegments(): array
    {
        return $this->segments('skip_segments');
    }

    /**
     * The public page that shows the newsletter in a browser.
     */
    public function getViewOnlineLink(): string
    {
        return $this->string('view_online_link');
    }

    /**
     * The public page of the click report.
     */
    public function getReportLink(): string
    {
        return $this->string('visual_report_link');
    }

    /**
     * All the figures NewsMAN gives (total_sent, unique_views, unique_view_rate, ...).
     *
     * @return array<int|string, mixed>
     */
    public function getStats(): array
    {
        return $this->arr('stats');
    }

    /**
     * One figure as a whole number; 0 when NewsMAN does not give it.
     */
    public function getStat(string $name): int
    {
        $value = $this->getStats()[$name] ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * How many messages were sent.
     */
    public function getTotalSent(): int
    {
        return $this->getStat('total_sent');
    }

    /**
     * How many recipients opened it.
     */
    public function getUniqueViews(): int
    {
        return $this->getStat('unique_views');
    }

    /**
     * How many recipients clicked a link.
     */
    public function getUniqueClicks(): int
    {
        return $this->getStat('unique_clicks');
    }

    public function getBounces(): int
    {
        return $this->getStat('bounces');
    }

    public function getUnsubscribes(): int
    {
        // NewsMAN spells the key "unsubcribes"; the right spelling is read too, in case it is fixed.
        $stats = $this->getStats();

        return $this->getStat(array_key_exists('unsubscribes', $stats) ? 'unsubscribes' : 'unsubcribes');
    }

    public function getSpamReports(): int
    {
        return $this->getStat('spam_reports');
    }

    /**
     * @return array<string, string>
     */
    private function segments(string $field): array
    {
        $segments = [];
        foreach ($this->arr($field) as $segment) {
            if (is_array($segment) && isset($segment['segment_id']) && is_scalar($segment['segment_id'])) {
                $name = $segment['segment_name'] ?? '';
                $segments[(string) $segment['segment_id']] = is_scalar($name) ? (string) $name : '';
            }
        }

        return $segments;
    }
}
