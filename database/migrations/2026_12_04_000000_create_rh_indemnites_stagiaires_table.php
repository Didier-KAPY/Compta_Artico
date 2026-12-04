<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('rh_indemnites_stagiaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entreprise_id')->constrained('entreprises')->cascadeOnDelete();
            $table->foreignId('employe_id')->constrained('rh_employes')->restrictOnDelete();
            $table->foreignId('contrat_id')->constrained('rh_contrats')->restrictOnDelete();
            $table->unsignedSmallInteger('annee');
            $table->unsignedTinyInteger('mois');
            $table->decimal('montant', 18, 2);
            $table->string('monnaie', 3)->default('CDF');
            $table->string('statut', 30)->default('À valider');
            $table->text('observation')->nullable();
            $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('valide_le')->nullable();
            $table->foreignId('paye_par')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date_paiement')->nullable();
            $table->string('mode_paiement', 40)->nullable();
            $table->string('reference_paiement', 190)->nullable();
            $table->timestamps();
            $table->unique(['employe_id', 'annee', 'mois'], 'rh_indemnite_stagiaire_periode_unique');
            $table->unique(['entreprise_id', 'reference_paiement'], 'rh_indemnite_stagiaire_reference_unique');
            $table->index(['entreprise_id', 'statut', 'annee', 'mois'], 'rh_indemnite_stagiaire_liste_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rh_indemnites_stagiaires');
    }
};
