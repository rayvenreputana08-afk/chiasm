<?php
/**
 * View Health Service Details
 */
require_once '../classes/HealthService.php';
require_once '../classes/EncounterDetail.php';
require_once '../classes/Vitals.php';
require_once '../classes/ServiceProgram.php';
require_once '../classes/HealthWorker.php';

// Check if user is logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$page_title = 'Health Service Details';
$active_page = 'encounters';
$base_path = '../';
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$canManageEncounters = in_array($_SESSION['role'] ?? '', ['admin', 'nurse'], true);

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php?error=invalid_id');
    exit;
}

$encounter = new HealthService();
$encounter->encounter_id = $_GET['id'];
$encounterData = $encounter->readOne();

if (!$encounterData) {
    header('Location: index.php?error=not_found');
    exit;
}

// Get encounter details
$detail = new EncounterDetail();
$details = $detail->getByEncounter($_GET['id']);

// Get vitals
$vitals = new Vitals();
$vitalsData = $vitals->getByEncounter($_GET['id']);

// Get health workers for dropdown
$worker = new HealthWorker();
$workers = $worker->readAll();

$message = '';
    if (isset($_GET['msg']) && $_GET['msg'] == 'created') {
    $message = "Health service created successfully!";
} elseif (isset($_GET['msg']) && $_GET['msg'] == 'updated') {
    $message = "Health service updated successfully!";
} elseif (isset($_GET['msg']) && $_GET['msg'] == 'detail_saved') {
    $message = "Consultation detail added successfully!";
} elseif (isset($_GET['msg']) && $_GET['msg'] == 'detail_deleted') {
    $message = "Consultation detail deleted successfully!";
} elseif (isset($_GET['msg']) && $_GET['msg'] == 'error') {
    $message = "An error occurred. Please try again.";
}

require_once '../includes/header.php';
?>
    <style>
        .status-header {
            background: linear-gradient(135deg, #2c7a7b, #38a169);
            border-radius: 1rem;
            padding: 24px 24px 20px;
            color: #ffffff;
        }
        .status-header h4 {
            color: #ffffff;
            margin-bottom: 0.35rem;
        }
        .status-header p {
            color: rgba(255,255,255,0.92);
        }
        .status-header p a {
            color: #f8f9fa;
            text-decoration: underline;
        }
        .status-header .btn-light {
            background: rgba(255,255,255,0.95);
            color: #2c7a7b;
            border-color: rgba(0,0,0,0.08);
        }
    </style>
    
    <div class="container mt-4">
        <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Status Header -->
        <div class="status-header mb-4">
            <div class="row align-items-center">
                <div class="col">
                    <h4><i class="bi bi-clipboard2-pulse me-2"></i>Health Service #<?php echo $encounterData['encounter_id']; ?></h4>
                    <p class="mb-0">
                        <i class="bi bi-person me-1"></i>
                        <a href="../patients/view.php?id=<?php echo $encounterData['patient_id']; ?>" class="text-white">
                            <?php echo htmlspecialchars($encounterData['last_name'] . ', ' . $encounterData['first_name']); ?>
                        </a>
                        | <i class="bi bi-calendar me-1"></i><?php echo $encounterData['date_submitted']; ?>
                    </p>
                </div>
                <div class="col-auto">
                    <?php if ($canManageEncounters): ?>
                    <a href="edit.php?id=<?php echo $encounterData['encounter_id']; ?>" class="btn btn-light">
                        <i class="bi bi-pencil me-1"></i>Edit
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Vitals -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-heart-pulse me-2"></i>Vital Signs</h6>
                        <?php if ($canManageEncounters): ?>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#vitalsModal">
                            <i class="bi bi-plus"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($vitalsData)): ?>
                        <?php $v = $vitalsData[0]; ?>
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2">
                                    <small class="text-muted d-block">Blood Pressure</small>
                                    <strong class="fs-5"><?php echo htmlspecialchars($v['blood_pressure'] ?: 'N/A'); ?></strong>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2">
                                    <small class="text-muted d-block">Heart Rate</small>
                                    <strong class="fs-5"><?php echo $v['heart_rate'] ?: 'N/A'; ?> <small>bpm</small></strong>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2">
                                    <small class="text-muted d-block">Temperature</small>
                                    <strong class="fs-5"><?php echo $v['temp_celsius'] ?: 'N/A'; ?> <small>°C</small></strong>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2">
                                    <small class="text-muted d-block">Weight</small>
                                    <strong class="fs-5"><?php echo $v['weight_kg'] ?: 'N/A'; ?> <small>kg</small></strong>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2">
                                    <small class="text-muted d-block">Height</small>
                                    <strong class="fs-5"><?php echo $v['height_cm'] ?: 'N/A'; ?> <small>cm</small></strong>
                                </div>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="border rounded p-2">
                                    <small class="text-muted d-block">BMI</small>
                                    <strong class="fs-5"><?php echo $v['bmi'] ?: 'N/A'; ?></strong>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center mb-0">No vitals recorded yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Encounter Details -->
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-file-medical me-2"></i>Consultation Details</h6>
                        <?php if ($canManageEncounters): ?>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailModal">
                            <i class="bi bi-plus"></i> Add Detail
                        </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($details)): ?>
                        <?php foreach ($details as $d): ?>
                        <div class="border rounded p-3 mb-2 d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <p class="mb-0"><strong>Treatment:</strong> <?php echo htmlspecialchars($d['treatment_medication']); ?></p>
                                <?php if (!empty($d['worker_name'])): ?>
                                <small class="text-muted">By: <?php echo htmlspecialchars($d['worker_name'] . ' (' . $d['role'] . ')'); ?></small>
                                <?php endif; ?>
                            </div>
                            <?php if ($isAdmin): ?>
                            <a href="delete_detail.php?id=<?php echo $d['encounter_detail_id']; ?>&encounter_id=<?php echo $encounterData['encounter_id']; ?>" 
                               class="btn btn-sm btn-outline-danger ms-2" 
                               onclick="return confirm('Are you sure you want to delete this consultation detail?')">
                                <i class="bi bi-trash"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <p class="text-muted text-center mb-0">No consultation details yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Vitals Modal -->
    <div class="modal fade" id="vitalsModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Record Vital Signs</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="save_vitals.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="encounter_id" value="<?php echo $encounterData['encounter_id']; ?>">
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label class="form-label">Weight (kg)</label>
                                <input type="number" step="0.1" name="weight_kg" class="form-control">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Height (cm)</label>
                                <input type="number" step="0.1" name="height_cm" class="form-control">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Blood Pressure</label>
                                <input type="text" name="blood_pressure" class="form-control" placeholder="120/80">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Heart Rate (bpm)</label>
                                <input type="number" name="heart_rate" class="form-control">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">Temperature (°C)</label>
                                <input type="number" step="0.1" name="temp_celsius" class="form-control">
                            </div>
                            <div class="col-6 mb-3">
                                <label class="form-label">MUAC (cm)</label>
                                <input type="number" step="0.1" name="muac_cm" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Vitals</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Detail Modal -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Consultation Detail</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="save_detail.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="encounter_id" value="<?php echo $encounterData['encounter_id']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Health Worker</label>
                            <select name="worker_id" class="form-select">
                                <option value="">Select...</option>
                                <?php foreach ($workers as $w): ?>
                                <option value="<?php echo $w['worker_id']; ?>"><?php echo htmlspecialchars($w['full_name'] . ' (' . $w['role'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Symptoms/Illness</label>
                            <textarea id="symptoms_input" class="form-control" rows="2" placeholder="Describe the patient's symptoms or illness..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Treatment/Medication</label>
                            <textarea name="treatment_medication" id="treatment_medication" class="form-control" rows="2" readonly></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Detail</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Philippine local medicine and treatment mapping for common illnesses
        const philippineHealthMapping = {
            'fever': {
                treatment: 'Paracetamol 500mg every 4-6 hours, drink plenty of fluids, rest. Local remedy: Lagundi tea or sambong leaves for fever reduction.'
            },
            'cough': {
                treatment: 'Ambroxol or carbocisteine syrup, steam inhalation. Local remedy: Ginger tea with honey, or lagundi leaves boiled in water.'
            },
            'headache': {
                treatment: 'Ibuprofen 400mg every 6-8 hours, rest in quiet place. Local remedy: Bayabas (guava) leaves pounded and applied as poultice.'
            },
            'sore throat': {
                treatment: 'Lozenges, warm salt water gargle. Local remedy: Calamansi with honey and warm water, or akapulko leaves for gargle.'
            },
            'nausea': {
                treatment: 'Metoclopramide 10mg, rest. Local remedy: Ginger tea, or banana leaves for relief.'
            },
            'diarrhea': {
                treatment: 'Oral rehydration solution (ORS), loperamide if severe. Local remedy: Banana (saba) with salt, or guava leaves tea.'
            },
            'abdominal pain': {
                treatment: 'Antacids, consult for proper diagnosis. Local remedy: Bayabas leaves tea, or malunggay leaves.'
            },
            'chest pain': {
                treatment: 'Immediate medical attention required, ECG monitoring. Local remedy: Not recommended - seek immediate medical help.'
            },
            'shortness of breath': {
                treatment: 'Bronchodilators, oxygen therapy. Local remedy: Lagundi leaves for respiratory relief.'
            },
            'fatigue': {
                treatment: 'Multivitamins, rest, balanced diet. Local remedy: Malunggay leaves, or ginger tea for energy.'
            },
            'vomiting': {
                treatment: 'Ondansetron, oral rehydration. Local remedy: Ginger tea, or calamansi juice.'
            },
            'stomach pain': {
                treatment: 'Antacids, proton pump inhibitors. Local remedy: Bayabas leaves tea, or banana consumption.'
            },
            'body pain': {
                treatment: 'Paracetamol or ibuprofen. Local remedy: Massage with coconut oil, or kalamansi rub.'
            },
            'cold': {
                treatment: 'Decongestants, rest, fluids. Local remedy: Calamansi with honey, or lagundi tea.'
            },
            'flu': {
                treatment: 'Antiviral medications, rest, fluids. Local remedy: Ginger tea, sambong leaves.'
            },
            'dizziness': {
                treatment: 'Antihistamines, rest. Local remedy: Ginger tea, or bayabas leaves.'
            },
            'rash': {
                treatment: 'Antihistamines, topical creams. Local remedy: Coconut oil application, or akapulko leaves.'
            },
            'wound': {
                treatment: 'Antiseptic cleaning, bandages. Local remedy: Coconut oil for healing, or guava leaves poultice.'
            },
            'toothache': {
                treatment: 'Pain relievers, dental consultation. Local remedy: Clove oil application, or guava leaves chew.'
            },
            'ear pain': {
                treatment: 'Ear drops, antibiotics if infected. Local remedy: Warm compress, or garlic oil drops.'
            }
        };

        // Auto-suggest treatment when typing symptoms
        document.getElementById('symptoms_input').addEventListener('input', function() {
            const symptoms = this.value.toLowerCase().trim();
            let matchedTreatment = '';

            if (symptoms.length > 0) {
                // Check for symptom matches
                for (const [symptom, data] of Object.entries(philippineHealthMapping)) {
                    if (symptoms.includes(symptom)) {
                        matchedTreatment = data.treatment;
                        break; // Take the first match
                    }
                }

                // If no specific match, provide general advice
                if (!matchedTreatment) {
                    matchedTreatment = 'Mangyaring kumonsulta sa doktor para sa wastong diagnosis at gamot. Magtamasa ng maayos na pahinga, uminom ng maraming tubig, at kumain ng nutritious na pagkain.';
                }
            }

            // Update the treatment field
            document.getElementById('treatment_medication').value = matchedTreatment;
        });

        // Allow manual editing of treatment if needed
        document.getElementById('treatment_medication').addEventListener('focus', function() {
            this.readOnly = false;
        });
    </script>

<?php require_once '../includes/footer.php'; ?>