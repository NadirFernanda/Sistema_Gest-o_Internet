<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class PaginationLanguageTest extends TestCase
{
    public function test_panel_pagination_is_in_portuguese_with_either_configured_locale(): void
    {
        foreach (['pt', 'en'] as $locale) {
            app()->setLocale($locale);

            $paginator = new LengthAwarePaginator(range(1, 30), 31, 30, 1, [
                'path' => '/clientes',
            ]);

            $html = $paginator->links()->render();

            $this->assertStringContainsString('A mostrar', $html);
            $this->assertStringContainsString('resultados', $html);
            $this->assertStringContainsString('Navegação por páginas', $html);
            $this->assertStringNotContainsString('Showing', $html);
        }
    }
}
