<?php

declare(strict_types=1);

namespace CurtainCall\Data;

use CurtainCall\Models\Production;

final class ProductionData extends Data
{
    public function __construct(
        public readonly int|string|null $id,
        public readonly ?string $name,
        public readonly ?string $dateStart,
        public readonly ?string $dateEnd,
        public readonly ?string $type,
        public readonly ?string $role,
        public readonly ?int $order = 0,
        public readonly ?string $thumbnailUrl = null,
        public readonly ?string $editUrl = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        /** @var int|null $id */
        $id = $data['ID'] ?? $data['Id'] ?? $data['id'] ?? null;
        /** @var string $name */
        $name = $data['name'] ?? $data['post_title'] ?? 'Untitled Production';
        /** @var string|null $dateStart */
        $dateStart = $data['dateStart'] ?? $data['date_start'] ?? null;
        /** @var string|null $dateEnd */
        $dateEnd = $data['dateEnd'] ?? $data['date_end'] ?? null;
        /** @var string|null $type */
        $type = $data['type'] ?? null;
        /** @var string|null $role */
        $role = $data['role'] ?? null;
        $order = (int) ($data['order'] ?? $data['custom_order'] ?? $data['customOrder'] ?? 0);
        /** @var string|null $thumbnailUrl */
        $thumbnailUrl = $data['thumbnailUrl'] ?? $data['thumbnail_url'] ?? null;
        /** @var string|null $editUrl */
        $editUrl = $data['editUrl'] ?? $data['edit_url'] ?? null;

        return new self(
            id: $id,
            name: $name,
            dateStart: $dateStart,
            dateEnd: $dateEnd,
            type: is_string($type) ? $type : null,
            role: $role,
            order: $order,
            thumbnailUrl: is_string($thumbnailUrl) && $thumbnailUrl !== '' ? $thumbnailUrl : null,
            editUrl: is_string($editUrl) && $editUrl !== '' ? $editUrl : null,
        );
    }

    public static function fromProduction(Production $production): self
    {
        $thumbnailUrl = $production->getImageData('thumbnail')?->src;
        $editUrl = get_edit_post_link($production->ID, 'raw') ?: null;

        return new self(
            id: $production->ID,
            name: $production->name ?: $production->post_title ?: 'Untitled Production',
            dateStart: $production->date_start ?: null,
            dateEnd: $production->date_end ?: null,
            type: $production->getJoinType(),
            role: $production->getJoinRole(),
            order: $production->getJoinOrder(),
            thumbnailUrl: $thumbnailUrl,
            editUrl: is_string($editUrl) ? $editUrl : null,
        );
    }

    public function toArray(): array
    {
        return [
            'ID' => $this->id,
            'name' => $this->name,
            'dateStart' => $this->dateStart,
            'dateEnd' => $this->dateEnd,
            'type' => $this->type,
            'role' => $this->role,
            'order' => $this->order,
            'thumbnailUrl' => $this->thumbnailUrl,
            'editUrl' => $this->editUrl,
        ];
    }
}
