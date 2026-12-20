<?php

declare(strict_types=1);

namespace PriceBee\Offers;

/** One of your offers as PriceBee has it from your feed */
final class Offer
{
    public function __construct(
        /** The id from your feed */
        public readonly string $externalId,
        public readonly ?int $feedId,
        public readonly string $title,
        /** Euros, VAT included */
        public readonly float $price,
        public readonly ?string $url,
        public readonly ?string $imageUrl,
        /** Shown on PriceBee */
        public readonly bool $active,
        /** When it was taken down: your feed dropped it, or deactivateOffers() */
        public readonly ?\DateTimeImmutable $deactivatedAt,
        /** Kept down through deactivateOffers() until then */
        public readonly ?\DateTimeImmutable $heldUntil,
        /** Shown on a PriceBee product page, next to other shops */
        public readonly bool $matched,
        public readonly \DateTimeImmutable $firstImportedAt,
        public readonly \DateTimeImmutable $updatedAt,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $time = fn (?string $value) => $value === null ? null : new \DateTimeImmutable($value);

        return new self(
            (string) $data['external_id'],
            isset($data['feed_id']) ? (int) $data['feed_id'] : null,
            (string) $data['title'],
            (float) $data['price'],
            $data['url'] ?? null,
            $data['image_url'] ?? null,
            (bool) $data['active'],
            $time($data['deactivated_at'] ?? null),
            $time($data['held_until'] ?? null),
            (bool) $data['matched'],
            new \DateTimeImmutable($data['first_imported_at']),
            new \DateTimeImmutable($data['updated_at']),
        );
    }
}
