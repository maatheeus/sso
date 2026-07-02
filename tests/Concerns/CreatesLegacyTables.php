<?php

declare(strict_types = 1);

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * As tabelas legadas (grupo_usuarios, usuarios, banco) não possuem migrations.
 * Este trait as recria no sqlite de teste com as colunas que o código usa.
 */
trait CreatesLegacyTables
{
    protected function createLegacyTables(): void
    {
        if (!Schema::hasTable('grupo_usuarios')) {
            Schema::create('grupo_usuarios', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedTinyInteger('tipo')->nullable();
                $table->string('nome', 50)->nullable();
                $table->string('descricao', 50)->nullable();
                $table->dateTime('created')->nullable();
                $table->unsignedTinyInteger('status')->nullable();
            });
        }

        if (!Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('grupo_id')->nullable();
                $table->unsignedTinyInteger('tipo')->default(1);
                $table->string('login', 80)->nullable();
                $table->string('senha', 50)->nullable();
                $table->string('nome', 200)->nullable();
                $table->string('email', 200)->nullable();
                $table->string('celular', 50)->nullable();
                $table->dateTime('created')->nullable();
                $table->dateTime('modified')->nullable();
                $table->boolean('status')->nullable();
                $table->smallInteger('acessarSistemas')->default(0);
            });
        }

        if (!Schema::hasTable('banco')) {
            Schema::create('banco', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('empresas_clientes_id')->nullable();
                $table->unsignedInteger('produtos_id')->nullable();
                $table->string('codigo_empresa', 10)->nullable();
                $table->string('descricao', 50)->nullable();
                $table->string('nome_banco', 100);
                $table->string('host', 50)->nullable();
                $table->string('usuario', 100);
                $table->string('senha', 100);
                $table->dateTime('created')->nullable();
                $table->unsignedInteger('status')->nullable();
                $table->date('prazo_ativacao')->nullable();
                $table->text('observacao_ativacao')->nullable();
                $table->string('usuario_master', 10)->nullable();
                $table->string('driver_db', 15)->nullable();
                $table->string('url_cliente', 255)->nullable();
                $table->date('data_bloquear')->nullable();
                $table->smallInteger('interno')->nullable()->default(0);
            });
        }
    }
}
