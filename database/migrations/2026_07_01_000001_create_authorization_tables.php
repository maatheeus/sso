<?php

declare(strict_types = 1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('acl_modulos', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('nome', 100);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->timestamps();
        });

        Schema::create('acl_telas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modulo_id')->constrained('acl_modulos')->cascadeOnDelete();
            $table->string('slug', 50);
            $table->string('nome', 100);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->timestamps();
            $table->unique(['modulo_id', 'slug']);
        });

        Schema::create('acl_permissoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tela_id')->constrained('acl_telas')->cascadeOnDelete();
            $table->string('acao', 30);
            $table->string('slug', 120)->unique();
            $table->string('nome', 100);
            $table->timestamps();
            $table->unique(['tela_id', 'acao']);
        });

        Schema::create('acl_grupo_permissao', function (Blueprint $table) {
            $table->unsignedInteger('grupo_id')->index();
            $table->foreignId('permissao_id')->constrained('acl_permissoes')->cascadeOnDelete();
            $table->primary(['grupo_id', 'permissao_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acl_grupo_permissao');
        Schema::dropIfExists('acl_permissoes');
        Schema::dropIfExists('acl_telas');
        Schema::dropIfExists('acl_modulos');
    }
};
