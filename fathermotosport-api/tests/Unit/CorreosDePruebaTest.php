<?php

namespace Tests\Unit;

use App\Support\CorreosDeVentas;
use Tests\TestCase;

class CorreosDePruebaTest extends TestCase
{
    public function test_dominios_reservados_cuentan_como_prueba(): void
    {
        config(['mail.dominios_prueba' => ['example.com', 'example.org', 'example.net', '.test', '.invalid', '.example']]);

        foreach (['cliente@example.com', 'x@sub.example.org', 'qa@tienda.test', 'a@b.invalid', 'ventas@fathermotosport.com'] as $email) {
            $this->assertTrue(CorreosDeVentas::esInterno($email), $email);
        }
        foreach (['cliente@gmail.com', 'x@myexample.com', 'a@test.com', 'b@examplecom.mx', '', null] as $email) {
            $this->assertFalse(CorreosDeVentas::esInterno($email), (string) $email);
        }
    }

    public function test_sin_dominios_configurados_solo_el_equipo(): void
    {
        config(['mail.dominios_prueba' => []]);

        $this->assertFalse(CorreosDeVentas::esInterno('cliente@example.com'));
        $this->assertTrue(CorreosDeVentas::esInterno('ventas@fathermotosport.com'));
    }
}
