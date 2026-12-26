<?php

declare(strict_types=1);

namespace Tests\Feature\AiMailing;

use App\AiMailing\Models\AiSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use ZipArchive;

class AiSkillAdminTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function non_admin_cannot_manage_ai_skills(): void
    {
        $user = $this->createUserWithWorkspace();
        $this->loginUser($user);

        $this->get(route('admin.ai-skills.index'))->assertForbidden();
    }

    #[Test]
    public function admin_can_create_skill_by_pasting_skill_id(): void
    {
        $user = $this->createUserWithWorkspace();
        $user->forceFill(['is_admin' => true])->save();
        $this->loginUser($user);

        $response = $this->post(route('admin.ai-skills.store'), [
            'name' => 'Wim newsletter skill',
            'anthropic_skill_id' => 'skill_01AbCdEfGhIjKlMnOpQrStUv',
            'version' => 'latest',
            'is_default' => '1',
        ]);

        $response->assertRedirect(route('admin.ai-skills.index'));

        $this->assertDatabaseHas('ai_skills', [
            'name' => 'Wim newsletter skill',
            'anthropic_skill_id' => 'skill_01AbCdEfGhIjKlMnOpQrStUv',
            'version' => 'latest',
            'is_default' => 1,
        ]);
    }

    #[Test]
    public function admin_can_create_skill_with_zip_only_without_skill_id(): void
    {
        config([
            'services.anthropic.api_key' => 'test-key-not-real',
            'services.anthropic.base_url' => 'https://api.anthropic.test',
        ]);

        Http::fake([
            'api.anthropic.test/v1/skills' => Http::response([
                'id' => 'skill_01FromZipUploadxxxxxxx',
                'display_name' => 'Zip Skill',
                'latest_version_id' => 'skver_01Latestxxxxxxxxxxxx',
            ], 200),
        ]);

        $user = $this->createUserWithWorkspace();
        $user->forceFill(['is_admin' => true])->save();
        $this->loginUser($user);

        $zip = $this->makeSkillZip();

        $response = $this->post(route('admin.ai-skills.store'), [
            'name' => 'From zip',
            'version' => 'latest',
            'skill_zip' => $zip,
            // anthropic_skill_id intentionally omitted
        ]);

        $response->assertRedirect(route('admin.ai-skills.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ai_skills', [
            'name' => 'From zip',
            'anthropic_skill_id' => 'skill_01FromZipUploadxxxxxxx',
            'version' => 'latest',
        ]);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.anthropic.test/v1/skills');
    }

    #[Test]
    public function create_requires_zip_or_skill_id(): void
    {
        $user = $this->createUserWithWorkspace();
        $user->forceFill(['is_admin' => true])->save();
        $this->loginUser($user);

        $response = $this->from(route('admin.ai-skills.create'))
            ->post(route('admin.ai-skills.store'), [
                'name' => 'Missing both',
                'version' => 'latest',
            ]);

        $response->assertRedirect(route('admin.ai-skills.create'));
        $response->assertSessionHasErrors(['anthropic_skill_id', 'skill_zip']);
    }

    private function makeSkillZip(): UploadedFile
    {
        $path = sys_get_temp_dir().'/sendportal-skill-test-'.uniqid('', true).'.zip';
        $archive = new ZipArchive();
        $this->assertTrue($archive->open($path, ZipArchive::CREATE));
        $archive->addFromString(
            'newsletter-skill/SKILL.md',
            "---\nname: newsletter-skill\n---\n# Newsletter\n"
        );
        $archive->close();

        return new UploadedFile($path, 'newsletter-skill.zip', 'application/zip', null, true);
    }

    #[Test]
    public function admin_can_update_and_delete_skill(): void
    {
        $user = $this->createUserWithWorkspace();
        $user->forceFill(['is_admin' => true])->save();
        $this->loginUser($user);

        $skill = AiSkill::query()->create([
            'name' => 'Old',
            'anthropic_skill_id' => 'skill_01OldSkillIdxxxxxxxxxx',
            'version' => 'latest',
            'is_default' => false,
        ]);

        $this->put(route('admin.ai-skills.update', $skill), [
            'name' => 'Updated',
            'anthropic_skill_id' => 'skill_01OldSkillIdxxxxxxxxxx',
            'version' => 'skver_01PinnedVersionxxxxxx',
            'is_default' => '1',
        ])->assertRedirect(route('admin.ai-skills.index'));

        $this->assertDatabaseHas('ai_skills', [
            'id' => $skill->id,
            'name' => 'Updated',
            'version' => 'skver_01PinnedVersionxxxxxx',
            'is_default' => 1,
        ]);

        $this->delete(route('admin.ai-skills.destroy', $skill))
            ->assertRedirect(route('admin.ai-skills.index'));

        $this->assertDatabaseMissing('ai_skills', ['id' => $skill->id]);
    }

    #[Test]
    public function setting_default_clears_previous_default(): void
    {
        $user = $this->createUserWithWorkspace();
        $user->forceFill(['is_admin' => true])->save();
        $this->loginUser($user);

        $first = AiSkill::query()->create([
            'name' => 'First',
            'anthropic_skill_id' => 'skill_01Firstxxxxxxxxxxxxxxx',
            'version' => 'latest',
            'is_default' => true,
        ]);

        $this->post(route('admin.ai-skills.store'), [
            'name' => 'Second',
            'anthropic_skill_id' => 'skill_01Secondxxxxxxxxxxxxxx',
            'version' => 'latest',
            'is_default' => '1',
        ])->assertRedirect(route('admin.ai-skills.index'));

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue(
            AiSkill::query()->where('anthropic_skill_id', 'skill_01Secondxxxxxxxxxxxxxx')->first()->is_default
        );
    }
}
