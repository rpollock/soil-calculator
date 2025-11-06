<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Soil Calculator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        window.calculatorRoute = "{{ route('calculator.calculate') }}";
    </script>
</head>
<body>
<div class="container d-flex justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card card-calc mt-4">
            <div class="card-body">
                <div class="text-center mb-3">
                    <div class="label-icon mb-2"><i class="bi bi-calculator"></i></div>
                    <h4 class="mb-1">Soil Calculator</h4>
                    <p class="muted small">Calculate the amount of soil needed for your project</p>
                </div>

                <form id="soilForm" class="mb-3">

                    <!-- width -->
                    <label class="form-label d-flex align-items-center gap-2">
                        <i class="bi bi-rulers"></i>
                        Width
                    </label>
                    <div class="input-group mb-3">
                        <input type="number" step="any" min="0" name="width" class="form-control input-pill" placeholder="Enter width" required>
                        <span class="input-group-text unit-badge">meters</span>
                    </div>

                    <!-- length -->
                    <label class="form-label d-flex align-items-center gap-2">
                        <i class="bi bi-rulers"></i>
                        Length
                    </label>
                    <div class="input-group mb-3">
                        <input type="number" step="any" min="0" name="length" class="form-control input-pill" placeholder="Enter length" required>
                        <span class="input-group-text unit-badge">meters</span>
                    </div>

                    <!-- depth -->
                    <label class="form-label d-flex align-items-center gap-2">
                        <i class="bi bi-box-seam"></i>
                        Depth
                    </label>
                    <div class="input-group mb-3">
                        <input type="number" step="any" min="0" name="depth" class="form-control input-pill" placeholder="Enter depth" required>
                        <span class="input-group-text unit-badge">meters</span>
                    </div>

                    <!-- soil density select -->
                    <label class="form-label d-flex align-items-center gap-2">
                        <i class="bi bi-droplet-half"></i>
                        Soil Density
                    </label>
                    <div class="mb-3">
                        <select class="form-select input-pill" name="soil_type" required>
                            <option value="">Select density type</option>
                            <option value="intensive">Intensive (1.3 t/m³)</option>
                            <option value="extensive">Extensive (1.1 t/m³)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <label class="form-label d-flex align-items-center gap-2">
                                <i class="bi bi-aspect-ratio"></i>
                                Measurements
                            </label>

                            <label class="form-label d-flex align-items-center gap-2">
                                <i class="bi bi-graph-up"></i>
                                Optimise By
                            </label>
                        </div>

                        <div class="d-flex gap-2">
                            <div class="select-arrow flex-fill">
                                <select name="unit" class="form-select input-pill">
                                    <option value="meters">Meters</option>
                                    <option value="feet">Feet</option>
                                    <option value="inches">Inches</option>
                                </select>
                            </div>

                            <div class="select-arrow flex-fill">
                                <select name="optimise_by" class="form-select input-pill">
                                    <option value="wastage">Wastage</option>
                                    <option value="cost">Cost</option>
                                </select>
                            </div>
                        </div>
                    </div>


                    <div>
                        <button id="calculateBtn" type="submit" class="btn btn-primary-custom w-100 text-white position-relative">
                            <span id="calcSpinner" class="spinner-border spinner-border-sm me-2 d-none"></span>
                            <i class="bi bi-calculator me-2"></i>
                            Calculate Soil Needed
                        </button>
                    </div>


                    <div id="errorBox" class="alert alert-danger mt-3 d-none"></div>
                </form>

                <!-- Results card -->
                <div id="resultsPanel" class="result-card shadow-soft d-none">
                    <h6 class="mb-2"><i class="bi bi-boxes me-2"></i> Results</h6>

                    <div class="results-grid">
                        <div>
                            <div class="small-muted">Cubic Meters</div>
                            <div class="fw-bold fs-5" id="displayVolume">0.00 m³</div>
                        </div>
                        <div>
                            <div class="small-muted">Liters</div>
                            <div class="fw-bold fs-5" id="displayLiters">0 L</div>
                        </div>

                        <div>
                            <div class="small-muted">Bags Needed</div>
                            <div id="displayBags" class="fw-bold fs-5">—</div>
                        </div>

                        <div>
                            <div class="small-muted">Cost</div>
                            <div id="displayCost" class="fw-bold fs-5">£0.00</div>
                        </div>
                    </div>

                    <div class="mt-3 small-muted" id="displayNote"></div>
                </div>

            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
