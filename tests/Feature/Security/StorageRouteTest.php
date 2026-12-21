<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Décision D5 : la route « storage/{path} » fournie par Laravel pour servir
 * le disque local privé est désactivée.
 */
class StorageRouteTest extends TestCase
{
    public function test_storage_routes_are_not_registered(): void
    {
        $this->assertFalse(config('filesystems.disks.local.serve'));
        $this->assertFalse(Route::has('storage.local'));
        $this->assertFalse(Route::has('storage.local.upload'));

        foreach (Route::getRoutes() as $route) {
            $this->assertStringStartsNotWith('storage/', $route->uri(), 'Route encore déclarée : '.$route->uri());
        }
    }

    public function test_storage_url_is_not_found(): void
    {
        $this->get('/storage/fichier.txt')->assertNotFound();
        $this->put('/storage/fichier.txt')->assertNotFound();
    }
}
