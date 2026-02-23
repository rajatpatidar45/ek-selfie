<?php

namespace App\Console\Commands;

use App\Models\Artist;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateArtistVideoCombinations extends Command
{
    protected $signature = 'videos:generate-combos
        {--team_id= : Optional team filter}
        {--out=artist_combos.txt : Output file in storage/app}
        {--only_active=1 : Only active artists (1/0)}
    ';

    protected $description = 'Generate combos (1..4) in one file: singles, doubles, triples, fours. Uses only positions 1..4 and only videos with non-empty url.';

    public function handle(): int
    {
        $teamId = $this->option('team_id');
        $out = (string) $this->option('out');
        $onlyActive = (int) $this->option('only_active') === 1;

        $query = Artist::query()
            ->where('team_id', 1)
            ->when($onlyActive, fn($q) => $q->active())
            ->whereHas('videos', function ($q) {
                $q->whereIn('position', ['1', '2', '3', '4'])
                    ->whereNotNull('url')
                    ->where('url', '!=', '');
            })
            ->with(['videos' => function ($q) {
                $q->whereIn('position', ['1', '2', '3', '4'])
                    ->whereNotNull('url')
                    ->where('url', '!=', '');
            }]);


        // dd($query->get()->toArray());


        if ($onlyActive) $query->active();
        if (!empty($teamId)) $query->where('team_id', (int) $teamId);

        $artistsRaw = $query->get();

        // Build compact list: id, slug_name, allowed_positions (ints)
        $artists = [];
        foreach ($artistsRaw as $artist) {
            // IMPORTANT: use raw original name (lowercase_with_underscores)
            $slugName = $artist->getRawOriginal('name');
            if (!$slugName) continue;

            $positions = $artist->videos
                ->filter(fn($v) => is_string($v->url) && trim($v->url) !== '')
                ->pluck('position')
                ->map(fn($p) => (int) $p)
                ->unique()
                ->sort()
                ->values()
                ->all();

            if (empty($positions)) {
                continue; // no usable videos in pos 1..4
            }

            $artists[] = [
                'id' => (int) $artist->id,
                'name' => $slugName,      // e.g. amadou_onana
                'allowed' => $positions,  // e.g. [1,2] or [1,3,4]
            ];
        }

        if (count($artists) === 0) {
            $this->error('No eligible artists found with valid videos (pos 1..4 + non-empty url).');
            return self::FAILURE;
        }

        // deterministic ordering
        usort($artists, fn($a, $b) => $a['id'] <=> $b['id']);
        $n = count($artists);

        $path = Storage::disk('local')->path($out);
        $fh = fopen($path, 'w');
        if (!$fh) {
            $this->error("Unable to open output file: {$path}");
            return self::FAILURE;
        }

        $written = 0;

        // Order required: singles -> doubles -> triples -> fours
        for ($k = 1; $k <= 4; $k++) {
            if ($n < $k) continue;

            $this->generateIndexCombos(0, $n, $k, [], function (array $idxCombo) use ($artists, $k, $fh, &$written) {
                $group = array_map(fn($i) => $artists[$i], $idxCombo);

                // slots must be exactly 1..k (your rule)
                $slots = range(1, $k);

                $assignment = $this->findAnyValidAssignmentSlots($group, $slots);
                if ($assignment === null) return;

                ksort($assignment);
                $parts = [];
                foreach ($assignment as $slot => $artist) {
                    $parts[] = $artist['name'] . '_' . $slot;
                }

                fwrite($fh, implode('_', $parts) . PHP_EOL);
                $written++;
            });
        }

        fclose($fh);

        $this->info("Eligible artists: {$n}");
        $this->info("Written lines: {$written}");
        $this->info("Saved to: storage/app/{$out}");

        return self::SUCCESS;
    }

    /**
     * Assign artists to distinct required slots, only if that position exists for the artist.
     * Returns [slot => artist] or null.
     */
    private function findAnyValidAssignmentSlots(array $group, array $slots): ?array
    {
        // hardest-first = faster
        usort($group, fn($a, $b) => count($a['allowed']) <=> count($b['allowed']));

        $used = [];
        $assign = [];

        return $this->dfsAssign($group, 0, $slots, $used, $assign) ? $assign : null;
    }

    private function dfsAssign(array $group, int $i, array $slots, array &$usedSlots, array &$assign): bool
    {
        if ($i >= count($group)) return true;

        $artist = $group[$i];

        foreach ($slots as $slot) {
            if (!empty($usedSlots[$slot])) continue;
            if (!in_array($slot, $artist['allowed'], true)) continue;

            $usedSlots[$slot] = true;
            $assign[$slot] = $artist;

            if ($this->dfsAssign($group, $i + 1, $slots, $usedSlots, $assign)) {
                return true;
            }

            unset($usedSlots[$slot], $assign[$slot]);
        }

        return false;
    }

    /**
     * Generate all k-combinations of indices (unordered)
     */
    private function generateIndexCombos(int $start, int $n, int $k, array $picked, callable $onCombo): void
    {
        if (count($picked) === $k) {
            $onCombo($picked);
            return;
        }

        $need = $k - count($picked);
        for ($i = $start; $i <= $n - $need; $i++) {
            $picked[] = $i;
            $this->generateIndexCombos($i + 1, $n, $k, $picked, $onCombo);
            array_pop($picked);
        }
    }
}
