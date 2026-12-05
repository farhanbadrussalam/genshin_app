<?php

namespace App\Console\Commands;

use App\Services\InteractiveMapSyncService;
use Illuminate\Console\Command;

class SyncInteractiveMapCommand extends Command
{
    protected $signature = 'map:sync
                            {--map=2 : HoYoLAB map_id (2=Teyvat, 7=Enkanomiya, 9=Chasm, 34=Sea of Bygone Eras, 36=Ancient Sacred Mountain, 37=Temple of Space, 40=Frost Moon, atau "all")}
                            {--lang=id-id : Bahasa label (id-id atau en-us)}';

    protected $description = 'Sinkronisasi data Peta Interaktif Genshin Impact (slices, kategori, anchor, dan marker) dari HoYoLAB Public API';

    public function handle(InteractiveMapSyncService $syncService): int
    {
        $mapOpt = (string) $this->option('map');
        $lang   = (string) $this->option('lang');

        $mapIds = strtolower($mapOpt) === 'all'
            ? array_keys(InteractiveMapSyncService::SUPPORTED_MAPS)
            : [(int) $mapOpt];

        foreach ($mapIds as $mapId) {
            $label = InteractiveMapSyncService::SUPPORTED_MAPS[$mapId] ?? "Map #{$mapId}";
            $this->info("Menyinkronkan {$label} (map_id={$mapId}, lang={$lang})...");

            try {
                $result = $syncService->syncMap($mapId, $lang);
                $this->line(
                    "  ✓ {$result['name']}: {$result['categories']} kategori, {$result['markers']} marker, {$result['anchors']} anchor wilayah, " . ($result['point_groups'] ?? 0) . ' zona berlapis.'
                );
            } catch (\Throwable $e) {
                $this->error("  ✗ Gagal sync map_id={$mapId}: {$e->getMessage()}");
                return self::FAILURE;
            }
        }

        $this->info('Sinkronisasi peta interaktif selesai.');
        return self::SUCCESS;
    }
}
