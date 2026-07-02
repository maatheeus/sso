<?php

declare(strict_types = 1);

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabelas de domínio legadas (faq, informativos, acl_*, etc.) não possuem migrations.
 * Este trait as recria no sqlite de teste com as colunas que o código usa.
 */
trait CreatesDomainTables
{
    protected function createDomainTables(): void
    {
        if (!Schema::hasTable('faq')) {
            Schema::create('faq', function (Blueprint $table) {
                $table->increments('id');
                $table->text('pergunta')->nullable();
                $table->text('resposta')->nullable();
                $table->string('tag', 100)->nullable();
                $table->dateTime('created')->nullable();
                $table->unsignedTinyInteger('status')->nullable();
                $table->unsignedInteger('usuario_id')->nullable();
            });
        }

        if (!Schema::hasTable('tipo_informativo')) {
            Schema::create('tipo_informativo', function (Blueprint $table) {
                $table->increments('id');
                $table->string('descricao', 100)->nullable();
                $table->string('sigla', 20)->nullable();
                $table->unsignedTinyInteger('status')->nullable();
                $table->dateTime('created')->nullable();
            });
        }

        if (!Schema::hasTable('informativos')) {
            Schema::create('informativos', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nivel', 50)->nullable();
                $table->string('titulo', 255)->nullable();
                $table->text('texto')->nullable();
                $table->unsignedTinyInteger('status')->nullable();
                $table->dateTime('created')->nullable();
                $table->unsignedInteger('tipo_informativo_id')->nullable();
                $table->unsignedInteger('tabelas_flex_id')->nullable();
                $table->unsignedInteger('produtos_id')->nullable();
                $table->unsignedInteger('empresas_clientes_id')->nullable();
                $table->date('data_inicio')->nullable();
                $table->date('data_fim')->nullable();
                $table->integer('periodicidade_dias')->nullable();
            });
        }

        if (!Schema::hasTable('empresas_clientes')) {
            Schema::create('empresas_clientes', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nome', 255)->nullable();
                $table->string('nome_fantasia', 255)->nullable();
                $table->unsignedTinyInteger('status')->nullable();
            });
        }

        if (!Schema::hasTable('produtos')) {
            Schema::create('produtos', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nome', 255)->nullable();
                $table->unsignedTinyInteger('status')->nullable();
            });
        }

        if (!Schema::hasTable('tabelas_flex')) {
            Schema::create('tabelas_flex', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nome', 255)->nullable();
                $table->string('descricao', 255)->nullable();
            });
        }

        if (!Schema::hasTable('acl_modulos')) {
            Schema::create('acl_modulos', function (Blueprint $table) {
                $table->increments('id');
                $table->string('slug', 100);
                $table->string('nome', 100);
                $table->integer('ordem')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('acl_telas')) {
            Schema::create('acl_telas', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('modulo_id')->nullable();
                $table->string('slug', 100);
                $table->string('nome', 100);
                $table->integer('ordem')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('acl_permissoes')) {
            Schema::create('acl_permissoes', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('tela_id')->nullable();
                $table->string('acao', 50)->nullable();
                $table->string('slug', 150)->nullable();
                $table->string('nome', 150)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('acl_grupo_permissao')) {
            Schema::create('acl_grupo_permissao', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('grupo_id');
                $table->unsignedInteger('permissao_id');
            });
        }
    }
}
