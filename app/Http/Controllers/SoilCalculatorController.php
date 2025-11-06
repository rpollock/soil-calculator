<?php
namespace App\Http\Controllers;

use App\Http\Requests\SoilCalculatorRequest;
use App\Services\BagRepository;

class SoilCalculatorController extends Controller
{
    private $densities = [
        'intensive' => 1.3,
        'extensive' => 1.1,
    ];

    public function index()
    {
        return view('soil-calculator.index', [
            'bags' => BagRepository::all(),
            'soilTypes' => $this->densities,
        ]);
    }

    public function calculate(SoilCalculatorRequest $request)
    {
        $length = (float) $request->input('length');
        $width  = (float) $request->input('width');
        $depth  = (float) $request->input('depth');
        $soilType = $request->input('soil_type');
        $unit = $request->input('unit', 'meters');
        $optimiseBy = $request->input('optimise_by', 'wastage');

        if (! isset($this->densities[$soilType])) {
            return response()->json(['error' => 'Unknown soil type.'], 422);
        }

        // Convert input measurements to meters if needed
        $lengthMeters = $this->convertToMeters($length, $unit);
        $widthMeters  = $this->convertToMeters($width, $unit);
        $depthMeters  = $this->convertToMeters($depth, $unit);
        $density = $this->densities[$soilType];
        $volumeM3 = $lengthMeters * $widthMeters * $depthMeters;
        $requiredKg = $volumeM3 * $density * 1000.0;
        $requiredKgRounded = round($requiredKg, 3);

        $bags = BagRepository::all();

        $result = $this->optimiseBags($requiredKg, $bags, $optimiseBy);

        return response()->json([
            'inputs' => [
                'length' => $length,
                'width' => $width,
                'depth' => $depth,
                'unit' => $unit,
                'soil_type' => $soilType,
                'density' => $density,
            ],
            'volumeM3' => round($volumeM3, 4),
            'requiredKg' => $requiredKgRounded,
            'bagOptions' => $bags,
            'solution' => $result,
        ]);
    }

    /**
     * Convert a value (in given unit) to meters.
     * units: meters, feet, inches
     */
    private function convertToMeters(float $value, string $unit): float
    {
        switch (strtolower($unit)) {
            case 'feet':
            case 'foot':
            case 'ft':
                return $value * 0.3048;
            case 'inches':
            case 'inch':
            case 'in':
                return $value * 0.0254;
            case 'meters':
            default:
                return $value;
        }
    }

    /**
     * optimiseBags: memory safe and supports optimisation by wastage or cost.
     *
     * @param float $requiredKg
     * @param array $bags  (each bag: ['id','name','weight','price'])
     * @param string $mode 'wastage'|'cost'
     * @return array
     */
    private function optimiseBags(float $requiredKg, array $bags, string $mode = 'wastage')
    {
        usort($bags, fn($a, $b) => $b['weight'] <=> $a['weight']);
        foreach ($bags as &$b) {
            if (isset($b['weight_kg']) && ! isset($b['weight'])) {
                $b['weight'] = (int) $b['weight_kg'];
            }
        }
        unset($b);

        $weights = array_column($bags, 'weight');
        $prices  = array_column($bags, 'price');
        $ids     = array_column($bags, 'id');

        $w0 = $weights[0] ?? 1000;
        $w1 = $weights[1] ?? 600;
        $w2 = $weights[2] ?? 25;

        $bestCandidates = [];
        $foundUnder20   = false;

        $max0 = min(20, (int) ceil($requiredKg / max(1, $w0)) + 1);
        $max1 = min(20, (int) ceil($requiredKg / max(1, $w1)) + 1);

        for ($c0 = 0; $c0 <= $max0; $c0++) {
            for ($c1 = 0; $c1 <= $max1; $c1++) {

                $providedSoFar = $c0 * $w0 + $c1 * $w1;

                if ($providedSoFar >= $requiredKg) {
                    $c2 = 0;
                } else {
                    $remaining = $requiredKg - $providedSoFar;
                    $c2 = (int) ceil($remaining / max(1, $w2));
                }

                $providedTotal = $c0 * $w0 + $c1 * $w1 + $c2 * $w2;

                if ($providedTotal < $requiredKg) {
                    continue;
                }

                $wastagePct = ($providedTotal - $requiredKg) / $providedTotal * 100;
                $wastagePct = round($wastagePct, 6);

                $totalBags = $c0 + $c1 + $c2;
                $totalCost = $c0 * ($prices[0] ?? 0) + $c1 * ($prices[1] ?? 0) + $c2 * ($prices[2] ?? 0);

                $candidate = [
                    'counts' => [
                        $ids[0] => $c0,
                        $ids[1] => $c1,
                        $ids[2] => $c2,
                    ],
                    'providedKg' => $providedTotal,
                    'wastagePct' => $wastagePct,
                    'totalBags'  => $totalBags,
                    'totalCost'  => round($totalCost, 2),
                ];

                if ($wastagePct <= 20) {
                    $foundUnder20 = true;
                    $bestCandidates[] = $candidate;
                } else {
                    if (! $foundUnder20) {
                        $bestCandidates[] = $candidate;
                    }
                }
            }
        }

        if (empty($bestCandidates)) {
            $smallBag = end($bags);
            return [
                'counts'      => [$ids[0] => 0, $ids[1] => 0, $ids[2] => 1],
                'providedKg'  => $smallBag['weight'] ?? 25,
                'wastagePct'  => 100,
                'totalBags'   => 1,
                'totalCost'   => $smallBag['price'] ?? 0,
                'note'        => 'Fallback — no combination found',
            ];
        }

        if ($foundUnder20) {
            $bestCandidates = array_filter($bestCandidates, fn($c) => $c['wastagePct'] <= 20);
        }

        if ($mode === 'cost') {
            // primary: cost, then wastage, then number of bags
            usort($bestCandidates, function ($a, $b) {
                $cost = $a['totalCost'] <=> $b['totalCost'];
                if ($cost !== 0) return $cost;

                $waste = $a['wastagePct'] <=> $b['wastagePct'];
                if ($waste !== 0) return $waste;

                return $a['totalBags'] <=> $b['totalBags'];
            });
        } else {
            usort($bestCandidates, function ($a, $b) {
                $waste = $a['wastagePct'] <=> $b['wastagePct'];
                if ($waste !== 0) return $waste;

                $bagsCompare = $a['totalBags'] <=> $b['totalBags'];
                if ($bagsCompare !== 0) return $bagsCompare;

                return $a['totalCost'] <=> $b['totalCost'];
            });
        }

        $best = $bestCandidates[0];

        $breakdown = [];
        foreach ($best['counts'] as $bagId => $count) {
            if ($count == 0) continue;
            $meta = null;
            foreach ($bags as $b) {
                if ($b['id'] == $bagId) {
                    $meta = $b;
                    break;
                }
            }
            if ($meta) {
                $breakdown[] = [
                    'id'       => $bagId,
                    'name'     => $meta['name'],
                    'weight'   => $meta['weight'],
                    'count'    => $count,
                    'subtotal' => round($count * $meta['price'], 2),
                ];
            }
        }

        return [
            'breakdown'  => $breakdown,
            'providedKg' => round($best['providedKg'], 3),
            'wastagePct' => round($best['wastagePct'], 2),
            'totalBags'  => $best['totalBags'],
            'totalCost'  => round($best['totalCost'], 2),
            'note'       => $best['wastagePct'] <= 20
                ? 'Acceptable (≤20% wastage)'
                : 'No combination ≤20% wastage found; best available selected',
        ];
    }
}
