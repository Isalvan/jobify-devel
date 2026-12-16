<?php

namespace Tests\Feature;

use App\Models\Aplicacion;
use App\Models\Candidato;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\Gasto;
use App\Models\Trabajo;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    use RefreshDatabase;

    private Candidato $candidato;
    private Empresa $empresa;
    private Trabajo $trabajo;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->candidato = Candidato::factory()->create();
        $this->empresa = Empresa::factory()->create();
        $this->trabajo = Trabajo::factory()->create(['empresa_id' => $this->empresa->id]);
    }

    private function como(Usuario $usuario): void
    {
        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($usuario->fresh());
    }

    private function admin(): Usuario
    {
        return Usuario::factory()->admin()->create();
    }

    private function aplicar(): Aplicacion
    {
        return Aplicacion::factory()->create([
            'candidato_id' => $this->candidato->id,
            'trabajo_id' => $this->trabajo->id,
        ]);
    }

    public function test_las_ofertas_se_listan_pero_los_borradores_no_se_ven(): void
    {
        $borrador = Trabajo::factory()->create(['empresa_id' => $this->empresa->id, 'estado' => 'borrador']);

        $this->getJson('/api/trabajos')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/trabajos/{$this->trabajo->id}")->assertOk();
        $this->getJson("/api/trabajos/{$borrador->id}")->assertNotFound();

        $this->como($this->empresa->usuario);
        $this->getJson("/api/trabajos/{$borrador->id}")->assertOk();
    }

    public function test_una_empresa_puede_registrarse_publicar_y_editar(): void
    {
        $token = $this->postJson('/api/register', [
            'tipo' => 'EMPRESA', 'name' => 'Acme', 'email' => 'acme@example.com',
            'password' => 'password12', 'password_confirmation' => 'password12',
            'descripcion' => 'Hacemos cosas', 'sector' => 'Tecnología',
            'tamano_empresa' => '1-10', 'ubicacion' => 'Torrelavega',
        ])->assertCreated()->assertJsonPath('user.rol', 'EMPRESA')->json('access_token');

        $id = $this->withToken($token)->postJson('/api/trabajos', [
            'titulo' => 'Dev', 'descripcion' => 'x', 'ubicacion' => 'x',
            'tipo_trabajo' => 'Temporal', 'modalidad' => 'PRESENCIAL', 'estado' => 'publicado',
        ])->assertCreated()->json('data.id');

        $this->putJson("/api/trabajos/$id", ['modalidad' => 'REMOTO'])
            ->assertOk()->assertJsonPath('data.modalidad', 'REMOTO');
    }

    public function test_un_candidato_puede_registrarse_y_no_puede_hacerse_admin(): void
    {
        $datos = [
            'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'password12',
            'password_confirmation' => 'password12', 'apellidos' => 'Ruiz',
            'fecha_nacimiento' => '2000-01-01', 'ubicacion' => 'Santander',
        ];

        $this->postJson('/api/register', $datos + ['tipo' => 'ADMIN'])->assertUnprocessable();
        $this->postJson('/api/register', $datos)->assertCreated()->assertJsonPath('user.rol', 'CANDIDATO');
    }

    public function test_los_datos_privados_y_el_cv_no_son_publicos(): void
    {
        $this->como($this->candidato->usuario);
        $this->putJson("/api/candidatos/{$this->candidato->id}", [
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
        ])->assertOk();
        $url = $this->getJson('/api/user')->assertOk()->json('data.candidato.url_cv');
        $perfil = "/api/usuarios/{$this->candidato->usuario_id}";

        $this->app['auth']->forgetGuards();
        $this->get("/api/$url")->assertOk();
        $this->get('/api/' . strtok($url, '?'))->assertForbidden();
        $this->getJson($perfil)->assertOk()
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.telefono')
            ->assertJsonMissingPath('data.candidato.fecha_nacimiento')
            ->assertJsonMissingPath('data.candidato.url_cv');

        // La empresa los ve cuando el candidato aplica a una de sus ofertas
        $this->como($this->empresa->usuario);
        $this->getJson($perfil)->assertJsonMissingPath('data.email');
        $this->aplicar();
        $this->como($this->empresa->usuario);
        $this->getJson($perfil)->assertJsonPath('data.email', $this->candidato->usuario->email);

        $this->travel(2)->hours();
        $this->get("/api/$url")->assertForbidden();
    }

    public function test_aplicar_con_el_cv_del_perfil(): void
    {
        Storage::disk('local')->put('cvs_perfil/mio.pdf', 'pdf');
        $this->candidato->update(['url_cv' => 'cvs_perfil/mio.pdf']);

        $this->como($this->candidato->usuario);
        $id = $this->postJson('/api/aplicaciones', ['trabajo_id' => $this->trabajo->id, 'use_profile_cv' => true])
            ->assertCreated()->json('data.id');

        $this->como($this->empresa->usuario);
        $cv = $this->getJson("/api/aplicaciones/$id")->assertOk()->json('data.cv');
        $this->get("/api/$cv")->assertOk();

        $this->como(Candidato::factory()->create()->usuario);
        $this->getJson("/api/aplicaciones/$id")->assertForbidden();
    }

    public function test_los_creditos_solo_los_carga_el_admin(): void
    {
        $ruta = "/api/empresas/{$this->empresa->id}/creditos";

        $this->como($this->empresa->usuario);
        $this->postJson($ruta, ['amount' => 1000])->assertForbidden();
        $this->como($this->admin());
        $this->postJson($ruta, ['amount' => 1000])->assertOk();
    }

    public function test_una_empresa_solo_ve_sus_gastos(): void
    {
        $otra = Empresa::factory()->create();
        foreach ([$this->empresa, $otra] as $e) {
            Gasto::create(['empresa_id' => $e->id, 'concepto' => 'x', 'cantidad' => 10, 'fecha' => now()]);
        }

        $this->como($this->empresa->usuario);
        $this->getJson("/api/gastos?empresa_id={$otra->id}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.empresa_id', $this->empresa->id);
        $this->getJson("/api/gastos/stats?empresa_id={$otra->id}")->assertJsonPath('count', 1);
    }

    public function test_el_admin_desactiva_una_cuenta_y_ya_no_entra(): void
    {
        $usuario = $this->candidato->usuario;
        $usuario->createToken('x');

        $this->como($usuario);
        $this->putJson("/api/usuarios/{$usuario->id}", ['estado' => 'INACTIVO'])->assertOk();
        $this->assertSame('ACTIVO', $usuario->fresh()->estado);

        $this->como($this->admin());
        $this->putJson("/api/usuarios/{$usuario->id}", ['estado' => 'INACTIVO'])->assertOk();
        $this->assertSame(0, $usuario->tokens()->count());

        $this->app['auth']->shouldUse('web');
        $this->postJson('/api/login', ['email' => $usuario->email, 'password' => 'password'])->assertUnprocessable();
    }

    public function test_el_login_limita_los_intentos(): void
    {
        $datos = ['email' => 'x@example.com', 'password' => 'mala'];
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/login', $datos)->assertUnprocessable();
        }
        $this->postJson('/api/login', $datos)->assertTooManyRequests();
    }

    public function test_chat_y_valoraciones_requieren_candidatura(): void
    {
        $this->como($this->candidato->usuario);
        $chat = ['recipient_id' => $this->empresa->usuario_id, 'content' => 'hola'];
        $nota = ['trabajo_id' => $this->trabajo->id, 'puntuacion' => 5];

        $this->postJson('/api/chat', $chat)->assertForbidden();
        $this->postJson('/api/valoraciones', $nota)->assertForbidden();
        $this->aplicar();
        $this->postJson('/api/chat', $chat)->assertCreated()->assertJsonMissingPath('sender.email');
        $this->postJson('/api/valoraciones', $nota)->assertCreated();
    }

    public function test_un_empleado_ve_las_candidaturas_y_la_empresa_se_puede_borrar(): void
    {
        $this->aplicar();
        $empleado = Empleado::factory()->create(['empresa_id' => $this->empresa->id]);

        $this->como($empleado->usuario);
        $this->getJson('/api/aplicaciones')->assertOk()->assertJsonCount(1, 'data');

        $this->como($this->admin());
        $this->deleteJson("/api/usuarios/{$this->empresa->usuario_id}")->assertNoContent();
        $this->assertDatabaseMissing('empresas', ['id' => $this->empresa->id]);
    }
}
