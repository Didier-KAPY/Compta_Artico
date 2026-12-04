<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\BRCController;
use App\Http\Controllers\CarteServiceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EcritureComptableController;
use App\Http\Controllers\EntreeCaisseController;
use App\Http\Controllers\EtatFinancierController;
use App\Http\Controllers\EtatBesoinController;
use App\Http\Controllers\GrandLivreController;
use App\Http\Controllers\FinancialTrashController;
use App\Http\Controllers\FinancialAuditController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\ImportComptableController;
use App\Http\Controllers\JournalControllerRecu;
use App\Http\Controllers\ParametreController;
use App\Http\Controllers\PeriodeComptableController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\RessourceHumaineController;
use App\Http\Controllers\EmployeController;
use App\Http\Controllers\RhDocumentController;
use App\Http\Controllers\RhContratController;
use App\Http\Controllers\RhPaieController;
use App\Http\Controllers\RhIndemniteStagiaireController;
use App\Http\Controllers\RhPayrollSettingController;
use App\Http\Controllers\RhPresenceController;
use App\Http\Controllers\QrAttendanceController;
use App\Http\Controllers\EmployeQrCodeController;
use App\Http\Controllers\RhSyntheseMensuelleController;
use App\Http\Controllers\RhPaiementController;
use App\Http\Controllers\RhAvenantContratController;
use App\Http\Controllers\RhPeriodePaieController;
use App\Http\Controllers\RhSettingController;
use App\Http\Controllers\SortieCaisseController;
use App\Http\Controllers\SauvegardeController;
use App\Http\Controllers\ClotureJournaliereController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::get('/', [AuthController::class, 'login'])->name('login');
Route::post('/', [AuthController::class, 'handlelogin'])->name('handlelogin');
Route::get('/login/succes', [AuthController::class, 'loginSucces'])->name('login.succes');

Route::middleware(['auth', 'force.password.change'])->group(function () {
    Route::get('/profil/photo', [ProfilController::class, 'photo'])->name('profil.photo');
    Route::get('/profil/logo', [ProfilController::class, 'logo'])->name('profil.logo');
    Route::get('/profil/cachet', [ProfilController::class, 'cachet'])->name('profil.cachet');
    Route::get('/profil', [ProfilController::class, 'index'])
        ->name('profil.index');
    Route::post('/profil/update', [ProfilController::class, 'update'])
        ->name('profil.update');
    Route::get('/profil/create', [ProfilController::class, 'createUser'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('profil.create');
    Route::post('/profil/store-user', [ProfilController::class, 'storeUser'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('profil.user.store');

    Route::get('/password-change', [AuthController::class, 'showChangePasswordForm'])
        ->withoutMiddleware('force.password.change')
        ->name('password.change');
    Route::post('/change-password', [AuthController::class, 'updatePassword'])
        ->withoutMiddleware('force.password.change')
        ->name('password.update');

    Route::get('/parametres', [ParametreController::class, 'parametre'])
        ->middleware('role:Super Admin,Admin,Directeur Général,Gérant,Gerant,DAF,Comptable,Directeur Technique')
        ->name('parametres.parametre');
    Route::redirect('/ressources-humaines', '/parametres/ressources-humaines');
    Route::prefix('/parametres/ressources-humaines')->name('parametres.rh.')
        ->group(function () {
            Route::get('/', [RessourceHumaineController::class, 'index'])->middleware('can:viewHRDashboard')->name('index');
            Route::get('/employes', [EmployeController::class, 'index'])->middleware('can:viewEmployees')->name('employes');
            Route::get('/employes/creer', [EmployeController::class, 'create'])->middleware('can:createEmployees')->name('employes.create');
            Route::post('/employes', [EmployeController::class, 'store'])->middleware('can:createEmployees')->name('employes.store');
            Route::get('/employes/{employe}', [EmployeController::class, 'show'])->middleware('can:viewEmployees')->name('employes.show');
            Route::get('/employes/{employe}/modifier', [EmployeController::class, 'edit'])->middleware('can:updateEmployees')->name('employes.edit');
            Route::put('/employes/{employe}', [EmployeController::class, 'update'])->middleware('can:updateEmployees')->name('employes.update');
            Route::delete('/employes/{employe}', [EmployeController::class, 'destroy'])->middleware('can:archiveEmployees')->name('employes.destroy');
            Route::get('/employes/{employe}/pdf', [EmployeController::class, 'pdf'])->middleware('can:viewEmployees')->name('employes.pdf');
            Route::post('/employes/{employe}/qr-code', [EmployeQrCodeController::class, 'generate'])->middleware('can:manageAttendance')->name('employes.qr.generate');
            Route::get('/employes/{employe}/qr-code', [EmployeQrCodeController::class, 'show'])->middleware('can:manageAttendance')->name('employes.qr.show');
            Route::patch('/employes/{employe}/qr-code', [EmployeQrCodeController::class, 'regenerate'])->middleware('can:manageAttendance')->name('employes.qr.regenerate');
            Route::get('/employes/{employe}/qr-code/telecharger', [EmployeQrCodeController::class, 'download'])->middleware('can:manageAttendance')->name('employes.qr.download');
            Route::post('/employes/{employe}/documents', [RhDocumentController::class, 'store'])->middleware('can:updateEmployees')->name('documents.store');
            Route::get('/documents/{document}/telecharger', [RhDocumentController::class, 'download'])->middleware('can:viewEmployeeSensitiveData')->name('documents.download');
            Route::get('/contrats', [RhContratController::class, 'index'])->middleware('can:viewContracts')->name('contrats');
            Route::get('/presences', [RhPresenceController::class, 'index'])->middleware('can:viewAttendance')->name('presences');
            Route::get('/presences/excel', [RhPresenceController::class, 'exportExcel'])->middleware('can:viewAttendance')->name('presences.excel');
            Route::get('/presences/scanner', [QrAttendanceController::class, 'scanner'])->middleware('can:manageAttendance')->name('presences.scanner');
            Route::get('/presences/scanner/photo/{employe}', [QrAttendanceController::class, 'photo'])->middleware('can:manageAttendance')->name('presences.photo');
            Route::get('/presences/scanner,', fn () => redirect()->route('parametres.rh.presences.scanner'))->middleware('can:manageAttendance');
            Route::post('/presences/scanner', [QrAttendanceController::class, 'scan'])->middleware(['can:manageAttendance', 'throttle:60,1'])->name('presences.scan');
            Route::get('/conges', [RessourceHumaineController::class, 'conges'])->middleware('can:viewTeamLeaves')->name('conges');
            Route::get('/paie', [RessourceHumaineController::class, 'paie'])->middleware('can:viewPayroll')->name('paie');
            Route::get('/indemnites-stagiaires', [RhIndemniteStagiaireController::class, 'index'])->middleware('can:viewPayroll')->name('indemnites-stagiaires');
            Route::get('/indemnites-stagiaires/pdf', [RhIndemniteStagiaireController::class, 'downloadPdf'])->middleware('can:viewPayroll')->name('indemnites-stagiaires.pdf');
            Route::get('/indemnites-stagiaires/{indemnite}/pdf', [RhIndemniteStagiaireController::class, 'downloadOnePdf'])->middleware('can:viewPayroll')->name('indemnites-stagiaires.item-pdf');
            Route::post('/indemnites-stagiaires', [RhIndemniteStagiaireController::class, 'store'])->middleware('can:createPayroll')->name('indemnites-stagiaires.store');
            Route::patch('/indemnites-stagiaires/{indemnite}/valider', [RhIndemniteStagiaireController::class, 'validateAllowance'])->middleware('can:validatePayroll')->name('indemnites-stagiaires.validate');
            Route::post('/indemnites-stagiaires/{indemnite}/payer', [RhIndemniteStagiaireController::class, 'pay'])->middleware('can:createPayroll')->name('indemnites-stagiaires.pay');
            Route::get('/periodes-paie', [RhPeriodePaieController::class, 'index'])->middleware('can:viewPayroll')->name('periodes');
            Route::post('/periodes-paie', [RhPeriodePaieController::class, 'store'])->middleware('can:createPayroll')->name('periodes.store');
            Route::put('/periodes-paie/{periode}', [RhPeriodePaieController::class, 'update'])->middleware('can:managePayrollPeriods')->name('periodes.update');
            Route::delete('/periodes-paie/{periode}', [RhPeriodePaieController::class, 'destroy'])->middleware('can:managePayrollPeriods')->name('periodes.destroy');
            Route::patch('/periodes-paie/{periode}/statut', [RhPeriodePaieController::class, 'transition'])->middleware('can:validatePayroll')->name('periodes.transition');
            Route::get('/evaluations', [RessourceHumaineController::class, 'evaluations'])->middleware('can:manageEvaluations')->name('evaluations');
            Route::get('/rapports', [RessourceHumaineController::class, 'rapports'])->middleware('can:viewHRReports')->name('rapports');
            Route::post('/contrats', [RhContratController::class, 'store'])->middleware('can:manageContracts')->name('contrats.store');
            Route::get('/contrats/{contrat}', [RhContratController::class, 'show'])->middleware('can:viewContracts')->name('contrats.show');
            Route::patch('/contrats/{contrat}/soumettre', [RhContratController::class, 'soumettre'])->middleware('can:manageContracts')->name('contrats.submit');
            Route::patch('/contrats/{contrat}/valider', [RhContratController::class, 'validateContract'])->middleware('can:validateContracts')->name('contrats.validate');
            Route::patch('/contrats/{contrat}/activer', [RhContratController::class, 'activer'])->middleware('can:validateContracts')->name('contrats.activate');
            Route::post('/contrats/{contrat}/renouveler', [RhContratController::class, 'renouveler'])->middleware('can:manageContracts')->name('contrats.renew');
            Route::patch('/contrats/{contrat}/terminer', [RhContratController::class, 'terminer'])->middleware('can:manageContracts')->name('contrats.terminate');
            Route::get('/contrats/{contrat}/pdf', [RhContratController::class, 'pdf'])->middleware('can:viewContracts')->name('contrats.pdf');
            Route::post('/contrats/{contrat}/avenants', [RhAvenantContratController::class, 'store'])->middleware('can:manageContracts')->name('contrats.avenants.store');
            Route::patch('/avenants/{avenant}/valider', [RhAvenantContratController::class, 'valider'])->middleware('can:validateContracts')->name('avenants.validate');
            Route::post('/presences', [RhPresenceController::class, 'store'])->middleware('can:manageAttendance')->name('presences.store');
            Route::patch('/presences/{presence}/statut', [RhPresenceController::class, 'transition'])->middleware('can:manageAttendance')->name('presences.transition');
            Route::patch('/presences/{presence}/corriger', [RhPresenceController::class, 'corriger'])->middleware('can:manageAttendance')->name('presences.correct');
            Route::get('/syntheses', [RhSyntheseMensuelleController::class, 'index'])->middleware('can:viewAttendanceSummaries')->name('syntheses');
            Route::post('/syntheses', [RhSyntheseMensuelleController::class, 'store'])->middleware('can:viewAttendanceSummaries')->name('syntheses.store');
            Route::post('/syntheses/generer-toutes', [RhSyntheseMensuelleController::class, 'storeAll'])->middleware('can:viewAttendanceSummaries')->name('syntheses.store-all');
            Route::patch('/syntheses/{synthese}/statut', [RhSyntheseMensuelleController::class, 'transition'])->middleware('can:viewAttendanceSummaries')->name('syntheses.transition');
            Route::put('/syntheses/{synthese}', [RhSyntheseMensuelleController::class, 'update'])->middleware('role:Super Admin')->name('syntheses.update');
            Route::delete('/syntheses/{synthese}', [RhSyntheseMensuelleController::class, 'destroy'])->middleware('role:Super Admin')->name('syntheses.destroy');
            Route::post('/conges', [RessourceHumaineController::class, 'storeConge'])->middleware('can:requestLeave')->name('conges.store');
            Route::patch('/conges/{conge}/statut', [RessourceHumaineController::class, 'statutConge'])->middleware('can:approveHRLeave')->name('conges.statut');
            Route::post('/paie', [RhPaieController::class, 'store'])->middleware('can:createPayroll')->name('paie.store');
            Route::post('/paie/generer-tous', [RhPaieController::class, 'storeAll'])->middleware('can:createPayroll')->name('paie.store-all');
            Route::get('/paie/bulletins-collectifs', [RhPaieController::class, 'downloadAll'])->middleware('can:viewPayslips')->name('paie.download-all');
            Route::get('/paie/{paie}/modifier', [RhPaieController::class, 'edit'])->middleware('can:createPayroll')->name('paie.edit');
            Route::put('/paie/{paie}', [RhPaieController::class, 'update'])->middleware('can:createPayroll')->name('paie.update');
            Route::patch('/paie/{p}/statut', [RhPaieController::class, 'transition'])->middleware('can:createPayroll')->name('paie.transition');
            Route::post('/paie/{paie}/paiements', [RhPaiementController::class, 'store'])->middleware('can:createPayroll')->name('paie.paiements.store');
            Route::get('/paie/{paie}/bulletin', [RessourceHumaineController::class, 'bulletin'])->middleware('can:viewPayslips')->name('paie.bulletin');
            Route::get('/parametres', [RhSettingController::class, 'index'])->middleware('can:manageHRSettings')->name('settings');
            Route::post('/parametres/horaires', [RhSettingController::class, 'storeSchedule'])->middleware('can:manageHRSettings')->name('settings.schedules.store');
            Route::put('/parametres/horaires/{horaire}', [RhSettingController::class, 'updateSchedule'])->middleware('can:manageHRSettings')->name('settings.schedules.update');
            Route::delete('/parametres/horaires/{horaire}', [RhSettingController::class, 'destroySchedule'])->middleware('can:manageHRSettings')->name('settings.schedules.destroy');
            Route::post('/parametres/rubriques-paie', [RhPayrollSettingController::class, 'store'])->middleware('can:manageHRSettings')->name('paie.settings.store');
            Route::put('/parametres/rubriques-paie/{rubrique}', [RhPayrollSettingController::class, 'update'])->middleware('can:manageHRSettings')->name('paie.settings.update');
            Route::delete('/parametres/rubriques-paie/{rubrique}', [RhPayrollSettingController::class, 'destroy'])->middleware('can:manageHRSettings')->name('paie.settings.destroy');
            Route::post('/evaluations', [RessourceHumaineController::class, 'storeEvaluation'])->middleware('can:manageEvaluations')->name('evaluations.store');
            Route::delete('/{type}/{id}', [RessourceHumaineController::class, 'destroy'])->middleware('can:deleteHR')->whereIn('type',['contrats','presences','conges','paie','evaluations'])->name('destroy');
            Route::get('/rapport/{format}', [RessourceHumaineController::class, 'report'])->middleware('can:exportHRReports')->whereIn('format',['print','pdf','excel'])->name('report');
        });
    Route::get('/parametres/audit-comptable', [FinancialAuditController::class, 'index'])
        ->middleware('can:viewFinancialAudit')
        ->name('parametres.audit.index');
    Route::delete('/parametres/audit-comptable', [FinancialAuditController::class, 'empty'])
        ->middleware('can:viewFinancialAudit')
        ->name('parametres.audit.empty');
    Route::prefix('/parametres/clotures-journalieres')->name('parametres.clotures.')
        ->middleware('role:Super Admin')->group(function () {
            Route::get('/', [ClotureJournaliereController::class, 'index'])->name('index');
            Route::get('/simulation', [ClotureJournaliereController::class, 'simulation'])->name('simulation');
            Route::post('/', [ClotureJournaliereController::class, 'store'])->name('store');
            Route::get('/{cloture}', [ClotureJournaliereController::class, 'show'])->name('show');
            Route::post('/{cloture}/verifier', [ClotureJournaliereController::class, 'verifier'])->name('verifier');
            Route::post('/{cloture}/reouvrir', [ClotureJournaliereController::class, 'reouvrir'])->name('reouvrir');
        });
    Route::prefix('/parametres/periodes-comptables')->name('parametres.periodes.')
        ->middleware('role:Super Admin')->group(function () {
            Route::get('/', [PeriodeComptableController::class, 'index'])->name('index');
            Route::get('/imprimer', [PeriodeComptableController::class, 'imprimer'])->name('imprimer');
            Route::get('/pdf', [PeriodeComptableController::class, 'telechargerPdf'])->name('pdf');
            Route::post('/', [PeriodeComptableController::class, 'store'])->name('store');
            Route::post('/{periode}/reouvrir', [PeriodeComptableController::class, 'reouvrir'])->name('reouvrir');
        });
    Route::prefix('/parametres/budgets')->name('parametres.budgets.')
        ->middleware(['feature:budget', 'can:viewBudget'])->group(function () {
            Route::get('/', [BudgetController::class, 'index'])->name('index');
            Route::get('/budgets-annuels', [BudgetController::class, 'budgetsAnnuels'])->name('annuels');
            Route::get('/lignes-budgetaires', [BudgetController::class, 'lignesBudgetaires'])->name('lignes');
            Route::get('/rubriques-budgetaires', [BudgetController::class, 'rubriques'])->name('rubriques');
            Route::post('/rubriques-budgetaires', [BudgetController::class, 'storeRubrique'])->middleware('can:manageBudgetLines')->name('rubriques.store');
            Route::patch('/rubriques-budgetaires/{rubriqueBudgetaire}', [BudgetController::class, 'updateRubrique'])->middleware('can:manageBudgetLines')->name('rubriques.update');
            Route::get('/engagements', [BudgetController::class, 'engagements'])->name('engagements');
            Route::get('/recettes', [BudgetController::class, 'recettes'])->name('recettes');
            Route::get('/depenses', [BudgetController::class, 'depenses'])->name('depenses');
            Route::get('/realisations', [BudgetController::class, 'realisations'])->name('realisations');
            Route::get('/execution-budgetaire', [BudgetController::class, 'execution'])->name('execution');
            Route::get('/mouvements', [BudgetController::class, 'mouvements'])->name('mouvements');
            Route::get('/etats-budgetaires', [BudgetController::class, 'etats'])->name('etats');
            Route::get('/revisions-transferts', [BudgetController::class, 'revisionsTransferts'])->name('revisions-transferts');
            Route::get('/rapports/{rapport}/{format}', [BudgetController::class, 'report'])
                ->whereIn('rapport', ['budgets', 'lignes', 'execution'])
                ->whereIn('format', ['print', 'pdf', 'excel'])
                ->name('report');
            Route::get('/{budget}/modifier', [BudgetController::class, 'edit'])->middleware('can:updateBudget')->name('edit');
            Route::put('/{budget}', [BudgetController::class, 'update'])->middleware('can:updateBudget')->name('update');
            Route::post('/exercices', [BudgetController::class, 'storeExercice'])->middleware('can:createBudget')->name('exercices.store');
            Route::patch('/exercices/{budgetExercice}/statut', [BudgetController::class, 'statutExercice'])->middleware('can:validateBudget')->name('exercices.statut');
            Route::post('/lignes', [BudgetController::class, 'storeLigne'])->middleware('can:manageBudgetLines')->name('lignes.store');
            Route::get('/lignes/{ligneBudgetaire}/modifier', [BudgetController::class, 'editLigne'])->middleware('can:manageBudgetLines')->name('lignes.edit');
            Route::put('/lignes/{ligneBudgetaire}', [BudgetController::class, 'updateLigne'])->middleware('can:manageBudgetLines')->name('lignes.update');
            Route::delete('/lignes/{ligneBudgetaire}', [BudgetController::class, 'destroyLigne'])->middleware('can:manageBudgetLines')->name('lignes.destroy');
            Route::patch('/lignes/{ligneBudgetaire}/valider', [BudgetController::class, 'validerLigne'])->middleware('can:validateBudget')->name('lignes.valider');
            Route::post('/lignes/{ligneBudgetaire}/revision', [BudgetController::class, 'revision'])->middleware('can:reviseBudget')->name('lignes.revision');
            Route::post('/lignes/{ligneBudgetaire}/mensualiser', [BudgetController::class, 'mensualiser'])->middleware('can:manageBudgetLines')->name('lignes.mensualiser');
            Route::post('/transferts', [BudgetController::class, 'transfert'])->middleware('can:transferBudget')->name('transferts.store');
            Route::post('/', [BudgetController::class, 'store'])->middleware('can:createBudget')->name('store');
            Route::delete('/{budget}', [BudgetController::class, 'destroy'])->middleware('can:updateBudget')->name('destroy');
        });
    Route::prefix('/parametres/imports')->name('parametres.imports.')
        ->middleware('role:Super Admin,DAF,Comptable')->group(function () {
            Route::get('/', [ImportComptableController::class, 'index'])->name('index');
            Route::post('/apercu', [ImportComptableController::class, 'preview'])->name('preview');
            Route::post('/confirmer', [ImportComptableController::class, 'store'])->name('store');
        });
    Route::prefix('/parametres/sauvegardes')->name('parametres.sauvegardes.')
        ->middleware('role:Super Admin')->group(function () {
            Route::get('/', [SauvegardeController::class, 'index'])->name('index');
            Route::post('/', [SauvegardeController::class, 'store'])->name('store');
            Route::post('/exporter-dossier', [SauvegardeController::class, 'exportPackage'])->name('export-package');
            Route::post('/importer', [SauvegardeController::class, 'import'])->name('import');
            Route::post('/importer/initier', [SauvegardeController::class, 'initChunkedImport'])->name('import.init');
            Route::post('/importer/bloc', [SauvegardeController::class, 'storeImportChunk'])->name('import.chunk');
            Route::post('/importer/finaliser', [SauvegardeController::class, 'finishChunkedImport'])->name('import.finish');
            Route::post('/importer-dossier', [SauvegardeController::class, 'importPackage'])->name('import-package');
            Route::get('/{fichier}', [SauvegardeController::class, 'download'])->name('download');
            Route::post('/restaurer/base', [SauvegardeController::class, 'restore'])->name('restore');
        });

    Route::prefix('/parametres/cartes-service')
        ->name('parametres.cartes-service.')
        ->middleware('can:manageServiceCards')
        ->group(function () {
            Route::get('/', [CarteServiceController::class, 'index'])->name('index');
            Route::get('/create', [CarteServiceController::class, 'create'])->name('create');
            Route::post('/', [CarteServiceController::class, 'store'])->name('store');
            Route::get('/{carteService}', [CarteServiceController::class, 'show'])->name('show');
            Route::get('/{carteService}/photo', [CarteServiceController::class, 'photo'])->name('photo');
            Route::get('/{carteService}/edit', [CarteServiceController::class, 'edit'])->name('edit');
            Route::put('/{carteService}', [CarteServiceController::class, 'update'])->name('update');
            Route::delete('/{carteService}', [CarteServiceController::class, 'destroy'])->name('destroy');
            Route::get('/{carteService}/pdf', [CarteServiceController::class, 'pdf'])->name('pdf');
        });
    Route::get('/parametres/utilisateurs', [ParametreController::class, 'utilisateurs'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.utilisateurs');
    Route::get('/parametres/entreprise', [ParametreController::class, 'entreprise'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.entreprise');
    Route::post('/parametres/update', [ParametreController::class, 'updateEntreprise'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.entreprise.update');

    Route::get('/parametres/ressources-humaines/departements', [ParametreController::class, 'departements'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.departements');
    Route::post('/parametres/ressources-humaines/departements', [ParametreController::class, 'storeDepartement'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.departements.store');
    Route::put('/parametres/ressources-humaines/departements/{departement}', [ParametreController::class, 'updateDepartement'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.departements.update');
    Route::delete('/parametres/ressources-humaines/departements/{departement}', [ParametreController::class, 'destroyDepartement'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.departements.destroy');
    Route::post('/parametres/ressources-humaines/fonctions', [ParametreController::class, 'storeFonction'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.fonctions.store');
    Route::put('/parametres/ressources-humaines/fonctions/{fonction}', [ParametreController::class, 'updateFonction'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.fonctions.update');
    Route::delete('/parametres/ressources-humaines/fonctions/{fonction}', [ParametreController::class, 'destroyFonction'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.fonctions.destroy');
    Route::patch('/parametres/utilisateurs/{user}/departement', [ParametreController::class, 'affecterDepartement'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.utilisateurs.departement');
    Route::patch('/parametres/utilisateurs/{user}/role', [ParametreController::class, 'changerRole'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.utilisateurs.role');
    Route::patch('/parametres/utilisateurs/{user}/mot-de-passe', [ParametreController::class, 'reinitialiserMotDePasse'])
        ->middleware('role:Super Admin,Admin,Gérant,Gerant,Directeur Général')
        ->name('parametres.utilisateurs.password.reset');
    Route::delete('/parametres/utilisateurs/{user}', [ParametreController::class, 'supprimerUtilisateur'])
        ->middleware('role:Super Admin')
        ->name('parametres.utilisateurs.destroy');
    Route::patch('/parametres/utilisateurs/{user}/restaurer', [ParametreController::class, 'restaurerUtilisateur'])
        ->middleware('role:Super Admin')
        ->name('parametres.utilisateurs.restore');

    Route::get('/parametres/comptables', [ParametreController::class, 'index'])
        ->middleware('role:Super Admin,DAF,Comptable')
        ->name('parametres.comptables.index');
    Route::post('/parametres/comptables', [ParametreController::class, 'store'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.comptables.store');
    Route::put('/parametres/comptables/compte-tableau-gerant', [ParametreController::class, 'updateDashboardGerantAccount'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.comptables.dashboard-gerant');
    Route::put('/parametres/comptables/{id}', [ParametreController::class, 'updateParametrageComptable'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.comptables.update');
    Route::delete('/parametres/comptables/{id}', [ParametreController::class, 'destroy'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.comptables.destroy');

    Route::get('/parametres/liste-des-comptes', [ParametreController::class, 'comptes'])
        ->middleware('role:Super Admin,DAF,Comptable')
        ->name('parametres.comptes');
    Route::get('/parametres/liste-des-comptes/create', [ParametreController::class, 'createCompte'])
        ->middleware('role:Super Admin,DAF,Comptable')
        ->name('parametres.comptes.create');
    Route::post('/parametres/liste-des-comptes', [ParametreController::class, 'storeCompte'])
        ->middleware('role:Super Admin,DAF,Comptable')
        ->name('parametres.comptes.store');
    Route::get('/parametres/liste-des-comptes/{id}/edit', [ParametreController::class, 'editCompte'])
        ->middleware('role:Super Admin,DAF,Comptable')
        ->name('parametres.comptes.edit');
    Route::put('/parametres/liste-des-comptes/{id}', [ParametreController::class, 'updateCompte'])
        ->middleware('role:Super Admin,DAF,Comptable')
        ->name('parametres.comptes.update');
    Route::delete('/parametres/liste-des-comptes/{id}', [ParametreController::class, 'destroyCompte'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.comptes.destroy');

    Route::get('/parametres/journal-types', [ParametreController::class, 'journalTypes'])
        ->middleware('role:Super Admin,DAF,Comptable')
        ->name('parametres.journal-types');
    Route::get('/parametres/journal-types/create', [ParametreController::class, 'createJournalType'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.journal-types.create');
    Route::post('/parametres/journal-types', [ParametreController::class, 'storeJournalType'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.journal-types.store');
    Route::get('/parametres/journal-types/{id}/edit', [ParametreController::class, 'editJournalType'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.journal-types.edit');
    Route::put('/parametres/journal-types/{id}', [ParametreController::class, 'updateJournalType'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.journal-types.update');
    Route::delete('/parametres/journal-types/{id}', [ParametreController::class, 'destroyJournalType'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.journal-types.destroy');

    Route::get('/parametres/taux-change/create', [ParametreController::class, 'createTauxChange'])
        ->middleware('role:Super Admin,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière')
        ->name('parametres.taux-change.create');
    Route::post('/parametres/taux-change', [ParametreController::class, 'storeTauxChange'])
        ->middleware('role:Super Admin,DAF')
        ->name('parametres.taux-change.store');
});

Route::middleware(['auth', 'force.password.change', 'accounting.open'])->group(function () {
    Route::get('/exports/{rapport}/{format}', function (Request $request, string $rapport, string $format) {
        $methodes = ['ecritures', 'journaux', 'operations-diverses', 'entrees', 'sorties', 'etat-besoins', 'grand-livre', 'tresorerie', 'releve', 'balance', 'bilan', 'compte-resultat'];
        abort_unless(in_array($rapport, $methodes, true), 404);
        $methode = str_replace('-', '', lcfirst(ucwords($rapport, '-')));
        return app(ReportExportController::class)->{$methode}($request, $format);
    })->whereIn('format', ['pdf', 'excel'])->name('exports.periode');
    Route::get('/dashboard', DashboardController::class)
        ->middleware('role:Super Admin,Admin,Gérant,Directeur Général,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière,Directeur Technique')
        ->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])
        ->withoutMiddleware('force.password.change')
        ->name('logout');

    Route::prefix('corbeille')->name('corbeille.')->middleware('can:viewFinancialTrash')->group(function () {
        Route::get('/', [FinancialTrashController::class, 'index'])->name('index');
        Route::delete('/vider', [FinancialTrashController::class, 'empty'])->name('empty');
        Route::get('/{module}/{id}', [FinancialTrashController::class, 'show'])->name('show');
        Route::post('/{module}/{id}/restaurer', [FinancialTrashController::class, 'restore'])->name('restore');
        Route::delete('/{module}/{id}/definitivement', [FinancialTrashController::class, 'forceDelete'])->name('force-delete');
    });

    Route::get('/etat-besoins/{id}/imprimer', [EtatBesoinController::class, 'imprimer'])
        ->middleware('can:viewEtatBesoinDetail')
        ->name('etat-besoins.imprimer');
    Route::get('/etat-besoins/{id}/pdf', [EtatBesoinController::class, 'telechargerPdf'])
        ->middleware('can:viewEtatBesoinDetail')
        ->name('etat-besoins.pdf');
    Route::post('/etat-besoins/{id}/piece-justificative', [EtatBesoinController::class, 'ajouterPieceJustificative'])
        ->middleware('can:consultEtatBesoin')
        ->name('etat-besoins.piece-justificative.store');
    Route::get('/etat-besoins/{id}/piece-justificative', [EtatBesoinController::class, 'pieceJustificative'])
        ->middleware('can:consultEtatBesoin')
        ->name('etat-besoins.piece-justificative.show');
    Route::delete('/etat-besoins/{id}/piece-justificative', [EtatBesoinController::class, 'supprimerPieceJustificative'])
        ->middleware(['can:consultEtatBesoin', 'can:deleteEtatBesoinAttachment'])
        ->name('etat-besoins.piece-justificative.destroy');
    Route::resource('etat-besoins', EtatBesoinController::class)
        ->only(['index']);
    Route::resource('etat-besoins', EtatBesoinController::class)
        ->only(['create', 'store'])
        ->middleware('can:createEtatBesoin');
    Route::resource('etat-besoins', EtatBesoinController::class)
        ->only(['show'])
        ->middleware('can:consultEtatBesoin');
    Route::resource('etat-besoins', EtatBesoinController::class)
        ->only(['edit', 'update'])
        ->middleware('can:manageEtatBesoin');
    Route::delete('/etat-besoins/{etat_besoin}', [EtatBesoinController::class, 'destroy'])
        ->middleware('can:deleteFinancialDocument')
        ->name('etat-besoins.destroy');
    Route::post('/etat-besoins/{id}/valider', [EtatBesoinController::class, 'valider'])
        ->middleware('can:validateEtatBesoin')
        ->name('etat-besoins.valider');
    Route::patch('/etat-besoins/{id}/reouvrir', [EtatBesoinController::class, 'reouvrir'])
        ->middleware('role:Super Admin')->name('etat-besoins.reouvrir');

    Route::get('/sortie-caisses/{id}/imprimer', [SortieCaisseController::class, 'imprimer'])
        ->name('sortie-caisses.imprimer');
    Route::get('/sortie-caisses/{id}/pdf', [SortieCaisseController::class, 'telechargerPdf'])
        ->name('sortie-caisses.pdf');
    Route::resource('sortie-caisses', SortieCaisseController::class)
        ->only(['create', 'store'])
        ->middleware('role:Super Admin,Admin,Directeur Général,Chargé des finances,Caissier,Caissière,Trésorier,Trésorière');
    Route::resource('sortie-caisses', SortieCaisseController::class)
        ->only(['edit', 'update'])
        ->middleware('role:Super Admin,Admin,Directeur Général');
    Route::delete('/sortie-caisses/{sortie_caiss}', [SortieCaisseController::class, 'destroy'])
        ->middleware('can:deleteFinancialDocument')->name('sortie-caisses.destroy');
    Route::post('/sortie-caisses/{id}/valider', [SortieCaisseController::class, 'valider'])
        ->middleware('role:Super Admin,Admin,Directeur Général,Chargé des finances,Caissier,Caissière,CaissiÃ¨re')
        ->name('sortie-caisses.valider');
    Route::post('/sortie-caisses/{id}/rejeter', [SortieCaisseController::class, 'rejeter'])
        ->middleware('role:Super Admin,Admin,Directeur Général')
        ->name('sortie-caisses.rejeter');
    Route::post('/sortie-caisses/{id}/attente', [SortieCaisseController::class, 'attente'])
        ->middleware('role:Super Admin,Admin,Directeur Général')
        ->name('sortie-caisses.attente');
    Route::patch('/sortie-caisses/{id}/reouvrir', [SortieCaisseController::class, 'reouvrir'])
        ->middleware('role:Super Admin,Admin')->name('sortie-caisses.reouvrir');
    Route::resource('sortie-caisses', SortieCaisseController::class)
        ->only(['index', 'show'])
        ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière');

    Route::get('/entree-caisses/statistiques', [EntreeCaisseController::class, 'statistiques'])
        ->middleware('can:manageEntreeCaisse')
        ->name('entree-caisses.statistiques');
    Route::get('/entree-caisses/{id}/imprimer', [EntreeCaisseController::class, 'imprimer'])
        ->name('entree-caisses.imprimer');
    Route::get('/entree-caisses/{id}/pdf', [EntreeCaisseController::class, 'telechargerPdf'])
        ->name('entree-caisses.pdf');
    Route::resource('entree-caisses', EntreeCaisseController::class)
        ->only(['create', 'store', 'edit', 'update'])
        ->middleware('can:manageEntreeCaisse');
    Route::delete('/entree-caisses/{entree_caiss}', [EntreeCaisseController::class, 'destroy'])
        ->middleware('can:deleteFinancialDocument')->name('entree-caisses.destroy');
    Route::get('/entree-caisse', [EntreeCaisseController::class, 'index'])
        ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière')
        ->name('entree-caisse.index');
    Route::post('/entree-caisses/{id}/valider', [EntreeCaisseController::class, 'valider'])
        ->middleware('can:manageEntreeCaisse')
        ->name('entree-caisses.valider');
    Route::post('/entree-caisses/{id}/rejeter', [EntreeCaisseController::class, 'rejeter'])
        ->middleware('can:manageEntreeCaisse')
        ->name('entree-caisses.rejeter');
    Route::patch('/entree-caisses/{id}/reouvrir', [EntreeCaisseController::class, 'reouvrir'])
        ->middleware('role:Super Admin')->name('entree-caisses.reouvrir');
    Route::get('/entree-caisse/{id}/edit', [EntreeCaisseController::class, 'edit'])
        ->middleware('can:manageEntreeCaisse')
        ->name('entree-caisse.edit');
    Route::put('/entree-caisse/{id}', [EntreeCaisseController::class, 'update'])
        ->middleware('can:manageEntreeCaisse')
        ->name('entree-caisse.update');
    Route::resource('entree-caisses', EntreeCaisseController::class)
        ->only(['index', 'show'])
        ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière,Chargé des finances,Chargé de finance,Charge de finance,Charger de finance');

    Route::prefix('journaux')->name('journaux.')->group(function () {
        Route::get('/banque', [JournalController::class, 'banque'])
            ->middleware('can:manageJournaux')
            ->name('banque');
        Route::get('/mobile', [JournalController::class, 'mobile'])
            ->middleware('can:manageJournaux')
            ->name('mobile');
        Route::get('/tresorerie', [JournalController::class, 'tresorerie'])
            ->middleware('can:viewTreasurySituation')
            ->name('tresorerie');
        Route::get('/transferts-internes', [JournalController::class, 'transfertsInternes'])
            ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière')
            ->name('transferts-internes');
        Route::post('/transferts-internes', [JournalController::class, 'enregistrerTransfertInterne'])
            ->middleware('role:Super Admin,Admin,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière')
            ->name('transferts-internes.store');
        Route::get('/transferts-internes/{reference}/bon', [JournalController::class, 'bonTransfertInterne'])
            ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière')
            ->name('transferts-internes.bon');
        Route::delete('/transferts-internes/{reference}', [JournalController::class, 'supprimerTransfertInterne'])
            ->middleware('role:Super Admin,Gérant,Gerant')
            ->name('transferts-internes.destroy');
        Route::get('/releve', [JournalController::class, 'releve'])
            ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable,Caissier,Caissière,Trésorier,Trésorière')
            ->name('releve');
        Route::post('/{id}/valider', [JournalController::class, 'valider'])
            ->middleware('role:Super Admin,Comptable,Caissier,Caissière,Trésorier,Trésorière')
            ->name('valider');
        Route::patch('/{id}/reouvrir', [JournalController::class, 'reouvrir'])
            ->middleware('role:Super Admin')
            ->name('reouvrir');
        Route::post('/{id}/rejeter', [JournalController::class, 'rejeter'])
            ->middleware('role:Super Admin')
            ->name('rejeter');
        Route::get('/{id}/recu', [JournalControllerRecu::class, 'recu'])
            ->middleware('can:manageJournaux')
            ->name('recu');
        Route::get('/{id}/recu/pdf', [JournalControllerRecu::class, 'telecharger'])
            ->middleware('can:manageJournaux')
            ->name('recu.pdf');
        Route::get('/{journal}/piece-justificative', [JournalController::class, 'pieceJustificative'])
            ->middleware('can:manageJournaux')
            ->name('piece');
        Route::get('/', [JournalController::class, 'index'])
            ->middleware('can:viewJournalIndex')
            ->name('index');
        Route::get('/create', [JournalController::class, 'create'])
            ->middleware('can:manageJournaux')
            ->name('create');
        Route::get('/create/caisse', [JournalController::class, 'createCaisse'])
            ->middleware('can:manageJournaux')
            ->name('create.caisse');
        Route::get('/create/banque', [JournalController::class, 'createBanque'])
            ->middleware('can:manageJournaux')
            ->name('create.banque');
        Route::get('/create/mobile', [JournalController::class, 'createMobile'])
            ->middleware('can:manageJournaux')
            ->name('create.mobile');
        Route::get('/caisse/{journal}', [JournalController::class, 'showCaisse'])->whereNumber('journal')->middleware('can:manageJournaux')->name('show.caisse');
        Route::get('/banque/{journal}', [JournalController::class, 'showBanque'])->whereNumber('journal')->middleware('can:manageJournaux')->name('show.banque');
        Route::get('/mobile/{journal}', [JournalController::class, 'showMobile'])->whereNumber('journal')->middleware('can:manageJournaux')->name('show.mobile');
        Route::post('/', [JournalController::class, 'store'])
            ->middleware('can:manageJournaux')
            ->name('store');
        Route::get('/{journal}', [JournalController::class, 'show'])
            ->whereNumber('journal')
            ->middleware('can:manageJournaux')
            ->name('show');
        Route::get('/{journal}/edit', [JournalController::class, 'edit'])
            ->middleware('can:manageJournaux')
            ->name('edit');
        Route::put('/{journal}', [JournalController::class, 'update'])
            ->middleware('can:manageJournaux')
            ->name('update');
        Route::delete('/{journal}', [JournalController::class, 'destroy'])
            ->middleware('can:deleteFinancialDocument')
            ->name('destroy');
    });

    Route::get('/grand-livre', [GrandLivreController::class, 'index'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Directeur Général,DAF,Comptable'])
        ->name('grandlivre.index');
    Route::get('/brc', [BRCController::class, 'index'])
        ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable')
        ->name('brc.index');
    Route::get('/brc/create', [BRCController::class, 'create'])
        ->middleware('role:Super Admin,Admin,Comptable,Chargé des finances')
        ->name('brc.create');
    Route::get('/brc/{brc}/piece-justificative', [BRCController::class, 'pieceJustificative'])
        ->name('brc.piece');

    Route::get('/brc/{brc}/pdf', [BRCController::class, 'telechargerPdf'])
        ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable')
        ->name('brc.pdf');
    Route::get('/brc/{brc}/excel', [BRCController::class, 'telechargerExcel'])
        ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable')
        ->name('brc.excel');
    Route::get('/brc/{brc}/edit', [BRCController::class, 'edit'])
        ->middleware('role:Super Admin')->name('brc.edit');
    Route::patch('/brc/{brc}', [BRCController::class, 'update'])
        ->middleware('role:Super Admin')->name('brc.update');
    Route::get('/brc/{brc}', [BRCController::class, 'show'])
        ->middleware('role:Super Admin,Admin,Directeur Général,DAF,Comptable')
        ->name('brc.show');
    Route::post('/brc', [BRCController::class, 'store'])
        ->middleware('role:Super Admin,Admin,Comptable,Chargé des finances')
        ->name('brc.store');
    Route::post('/brc/{brc}/valider', [BRCController::class, 'valider'])
        ->middleware('role:Super Admin,Comptable')
        ->name('brc.valider');
    Route::delete('/brc/{brc}', [BRCController::class, 'destroy'])
        ->middleware('can:deleteFinancialDocument')->name('brc.destroy');
    Route::get('/balance', [BalanceController::class, 'index'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Directeur Général,DAF,Comptable'])
        ->name('balance.index');
    Route::get('/diagnostic-comptable', \App\Http\Controllers\AccountingDiagnosticController::class)
        ->middleware('role:Super Admin')
        ->name('diagnostic-comptable');

    Route::prefix('comptabilite/etats-financiers')
        ->name('comptabilite.etats-financiers.')
        ->middleware([
            'feature:accounting',
            'role:Super Admin,Admin,Directeur Général,DAF,Comptable',
            'can:viewAccountingReports',
        ])
        ->group(function () {
            Route::get('/', [EtatFinancierController::class, 'index'])->name('index');
            Route::get('/bilan', [EtatFinancierController::class, 'bilan'])->name('bilan');
            Route::post('/bilan/archiver', [EtatFinancierController::class, 'archiverBilanInitial'])->name('bilan-archiver');
            Route::get('/bilan-initial/{bilanInitial}', [EtatFinancierController::class, 'consulterBilanInitial'])->name('bilan-initial');
            Route::get('/bilan-initial/{bilanInitial}/pdf', [EtatFinancierController::class, 'bilanInitialPdf'])->name('bilan-initial.pdf');
            Route::delete('/bilan-initial/{bilanInitial}', [EtatFinancierController::class, 'supprimerBilanInitial'])->name('bilan-initial.supprimer');
            Route::get('/bilan/pdf', [EtatFinancierController::class, 'bilanPdf'])->name('bilan-pdf');
            Route::get('/compte-resultat', [EtatFinancierController::class, 'compteResultat'])->name('compte-resultat');
            Route::get('/compte-resultat/pdf', [EtatFinancierController::class, 'compteResultatPdf'])->name('compte-resultat-pdf');
        });

    Route::get('/journaux/journal-des-opérations-diverses', [EcritureComptableController::class, 'imputationCompte'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Comptable'])
        ->name('comptabilite.imputation-compte');
    Route::post('/journaux/journal-des-opérations-diverses/{journal}/traiter', [EcritureComptableController::class, 'traiterJournal'])
        ->middleware(['feature:accounting', 'role:Super Admin,Comptable'])
        ->name('comptabilite.imputation-compte.traiter');
    Route::get('/journaux/journal-des-opérations-diverses/create', [EcritureComptableController::class, 'createOperationDiverse'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Comptable'])
        ->name('comptabilite.imputation-compte.create');
    Route::post('/journaux/journal-des-opérations-diverses', [EcritureComptableController::class, 'storeOperationDiverse'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Comptable'])
        ->name('comptabilite.imputation-compte.store');
    Route::get('/ecritures/create', [EcritureComptableController::class, 'ancienFormulaireOperationDiverse'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Comptable']);
    Route::post('/ecritures', [EcritureComptableController::class, 'ancienneSoumissionOperationDiverse'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Comptable']);
    Route::get('/ecritures', [EcritureComptableController::class, 'liste'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Directeur Général,DAF,Comptable'])
        ->name('ecritures.liste');
    Route::get('/ecritures/{id}', [EcritureComptableController::class, 'show'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Directeur Général,DAF,Comptable'])
        ->name('ecritures.show');
    Route::get('/ecritures/{id}/constatation', [\App\Http\Controllers\ConstatationComptableController::class, 'show'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Directeur Général,DAF,Comptable'])
        ->name('ecritures.constatation');
    Route::post('/ecritures/{id}/constatation', [\App\Http\Controllers\ConstatationComptableController::class, 'store'])
        ->middleware(['feature:accounting', 'role:Super Admin,Comptable'])
        ->name('ecritures.constatation.store');
    Route::post('/ecritures/{id}/valider', [EcritureComptableController::class, 'valider'])
        ->middleware(['feature:accounting', 'role:Super Admin,Comptable'])
        ->name('ecritures.valider');
    Route::get('/ecritures/{id}/piece-justificative', [EcritureComptableController::class, 'pieceJustificative'])
        ->middleware(['feature:accounting', 'role:Super Admin,Admin,Directeur Général,DAF,Comptable'])
        ->name('ecritures.piece');
    Route::post('/ecritures/{id}/piece-justificative', [EcritureComptableController::class, 'ajouterPieceJustificative'])
        ->middleware(['feature:accounting', 'role:Super Admin,Comptable,Chargé des finances,Chargé de finance,Charger de finance'])
        ->name('ecritures.piece.store');
    Route::delete('/ecritures/{id}/piece-justificative', [EcritureComptableController::class, 'supprimerPieceJustificative'])
        ->middleware(['feature:accounting', 'can:deleteAccountingAttachment'])
        ->name('ecritures.piece.destroy');
    Route::patch('/ecritures/{id}/reouvrir', [EcritureComptableController::class, 'reouvrir'])
        ->middleware(['feature:accounting', 'role:Super Admin'])
        ->name('ecritures.reouvrir');
    Route::get('/ecritures/{id}/modifier', [EcritureComptableController::class, 'edit'])
        ->middleware(['feature:accounting', 'role:Super Admin,Comptable'])
        ->name('ecritures.edit');
    Route::put('/ecritures/{id}', [EcritureComptableController::class, 'update'])
        ->middleware(['feature:accounting', 'role:Super Admin,Comptable'])
        ->name('ecritures.update');
    Route::delete('/ecritures/{id}', [EcritureComptableController::class, 'destroy'])
        ->middleware(['feature:accounting', 'can:deleteFinancialDocument'])
        ->name('ecritures.destroy');

});
