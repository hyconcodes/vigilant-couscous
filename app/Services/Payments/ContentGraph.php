<?php

namespace App\Services\Payments;

use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class ContentGraph
{
    /**
     * A purchase grants the container and every included item owned by the same
     * publisher, as the container exists at purchase time.
     *
     * @return Collection<int, Model>
     */
    public function includedSellables(Model $sellable): Collection
    {
        $rootOwnerId = $sellable->getAttribute('owner_id');
        $collected = collect([$sellable]);
        $queue = [$sellable];

        while ($queue !== []) {
            $current = array_shift($queue);

            foreach ($this->childrenOf($current) as $child) {
                if ((int) $child->getAttribute('owner_id') !== (int) $rootOwnerId) {
                    continue;
                }

                if ($collected->contains(fn (Model $item): bool => $item::class === $child::class && $item->getKey() === $child->getKey())) {
                    continue;
                }

                $collected->push($child);
                $queue[] = $child;
            }
        }

        return $collected->values();
    }

    /**
     * @return Collection<int, Model>
     */
    private function childrenOf(Model $sellable): Collection
    {
        return match (true) {
            $sellable instanceof Course => $sellable->items()->with('build')->get()->pluck('build')->filter(),
            $sellable instanceof Playlist => $sellable->items()->with('itemable')->get()->pluck('itemable')->filter(),
            $sellable instanceof Path => $sellable->phases()->with('items.itemable')->get()
                ->flatMap(fn ($phase) => $phase->items->pluck('itemable'))
                ->filter(),
            $sellable instanceof Build => collect(),
            default => collect(),
        };
    }
}
