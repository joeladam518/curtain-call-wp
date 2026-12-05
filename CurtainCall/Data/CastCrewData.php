<?php

declare(strict_types=1);

namespace CurtainCall\Data;

use CurtainCall\Models\CastAndCrew;

final class CastCrewData extends Data
{
    public function __construct(
        public readonly int|string|null $id,
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $fullName,
        public readonly ?string $role,
        public readonly ?string $type,
        public readonly ?int $order = 0,
        public readonly ?string $thumbnailUrl = null,
        public readonly ?string $editUrl = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        /** @var int|null $id */
        $id = $data['ID'] ?? $data['Id'] ?? $data['id'] ?? null;
        /** @var string|null $firstName */
        $firstName = $data['firstName'] ?? $data['name_first'] ?? $data['nameFirst'] ?? $data['first_name'] ?? null;
        /** @var string|null $lastName */
        $lastName = $data['lastName'] ?? $data['name_last'] ?? $data['last_name'] ?? $data['nameLast'] ?? null;
        /** @var string|null $fullName */
        $fullName = $data['fullName'] ?? $data['full_name'] ?? trim(($firstName ?? '') . ' ' . ($lastName ?? ''));
        /** @var string|null $role */
        $role = $data['role'] ?? null;
        /** @var string|null $type */
        $type = $data['type'] ?? null;
        $order = (int) ($data['order'] ?? $data['custom_order'] ?? $data['customOrder'] ?? 0);
        /** @var string|null $thumbnailUrl */
        $thumbnailUrl = $data['thumbnailUrl'] ?? $data['thumbnail_url'] ?? null;
        /** @var string|null $editUrl */
        $editUrl = $data['editUrl'] ?? $data['edit_url'] ?? null;

        return new self(
            id: $id,
            firstName: $firstName,
            lastName: $lastName,
            fullName: $fullName,
            role: $role,
            type: $type,
            order: $order,
            thumbnailUrl: is_string($thumbnailUrl) && $thumbnailUrl !== '' ? $thumbnailUrl : null,
            editUrl: is_string($editUrl) && $editUrl !== '' ? $editUrl : null,
        );
    }

    public static function fromCastCrew(CastAndCrew $castCrew): self
    {
        $thumbnailUrl = $castCrew->getImageData('thumbnail')?->src;
        $editUrl = get_edit_post_link($castCrew->ID, 'raw') ?: null;

        return new self(
            id: $castCrew->ID,
            firstName: $castCrew->name_first ?: null,
            lastName: $castCrew->name_last ?: null,
            fullName: $castCrew->getFullName() ?: null,
            role: $castCrew->getJoinRole(),
            type: $castCrew->getJoinType(),
            order: $castCrew->getJoinOrder(),
            thumbnailUrl: $thumbnailUrl,
            editUrl: is_string($editUrl) ? $editUrl : null,
        );
    }

    public function toArray(): array
    {
        return [
            'ID' => $this->id,
            'nameFirst' => $this->firstName,
            'nameLast' => $this->lastName,
            'fullName' => $this->fullName,
            'role' => $this->role,
            'type' => $this->type,
            'order' => $this->order,
            'thumbnailUrl' => $this->thumbnailUrl,
            'editUrl' => $this->editUrl,
        ];
    }
}
