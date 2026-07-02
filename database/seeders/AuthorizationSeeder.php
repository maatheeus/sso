<?php

declare(strict_types = 1);

namespace Database\Seeders;

use App\Enums\PermissionAction;
use App\Models\Module;
use App\Models\Permission;
use App\Models\Screen;
use App\Models\UserGroup;
use Illuminate\Database\Seeder;

class AuthorizationSeeder extends Seeder
{
    /** Grupos com acesso total hoje: Administradores, Suporte, Desenvolvimento. */
    private const FULL_ACCESS_GROUP_IDS = [1, 2, 3];

    /** Comunicação e Publicidade: apenas conteúdo. */
    private const CONTENT_GROUP_IDS = [4];

    public function run(): void
    {
        $structure = [
            'admin' => [
                'nome'    => 'Administração',
                'ordem'   => 1,
                'screens' => [
                    'users'   => 'Usuários',
                    'clients' => 'Clientes',
                ],
            ],
            'content' => [
                'nome'    => 'Conteúdo',
                'ordem'   => 2,
                'screens' => [
                    'informatives'      => 'Informativos',
                    'informative-types' => 'Tipos de Informativo',
                    'faqs'              => 'FAQ',
                ],
            ],
        ];

        $adminPermissionIds   = [];
        $contentPermissionIds = [];

        foreach ($structure as $moduleSlug => $moduleData) {
            $module = Module::firstOrCreate(
                ['slug' => $moduleSlug],
                ['nome' => $moduleData['nome'], 'ordem' => $moduleData['ordem']],
            );

            $screenOrder = 0;

            foreach ($moduleData['screens'] as $screenSlug => $screenName) {
                $screen = Screen::firstOrCreate(
                    ['modulo_id' => $module->id, 'slug' => $screenSlug],
                    ['nome' => $screenName, 'ordem' => ++$screenOrder],
                );

                foreach (PermissionAction::cases() as $action) {
                    $permission = Permission::firstOrCreate(
                        ['tela_id' => $screen->id, 'acao' => $action->value],
                        ['slug' => "{$screenSlug}.{$action->value}", 'nome' => "{$action->label()} {$screenName}"],
                    );

                    $adminPermissionIds[] = $permission->id;

                    if ($moduleSlug === 'content') {
                        $contentPermissionIds[] = $permission->id;
                    }
                }
            }
        }

        // Tela de gestão de permissões: ação única "manage", restrita a administradores
        $adminModule = Module::where('slug', 'admin')->firstOrFail();

        $permissionScreen = Screen::firstOrCreate(
            ['modulo_id' => $adminModule->id, 'slug' => 'permissions'],
            ['nome' => 'Permissões', 'ordem' => 99],
        );

        $managePermission = Permission::firstOrCreate(
            ['tela_id' => $permissionScreen->id, 'acao' => 'manage'],
            ['slug' => 'permissions.manage', 'nome' => 'Gerenciar Permissões'],
        );

        foreach (self::FULL_ACCESS_GROUP_IDS as $groupId) {
            UserGroup::find($groupId)?->permissions()->syncWithoutDetaching([...$adminPermissionIds, $managePermission->id]);
        }

        foreach (self::CONTENT_GROUP_IDS as $groupId) {
            UserGroup::find($groupId)?->permissions()->syncWithoutDetaching($contentPermissionIds);
        }

        UserGroup::flushAllPermissionCaches();
    }
}
