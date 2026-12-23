<?php

use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->editor = User::factory()->create();
    $this->editor->assignRole(Role::create(['name' => 'it_admin']));
    $this->actingAs($this->editor);
});

test('the article editor handles missing categories and uses the signed-in author', function () {
    $this->get(route('kb.create'))->assertOk()->assertSee('No active categories');

    $category = KbCategory::create(['name' => 'Hardware', 'slug' => 'hardware']);
    $draft = ['title' => 'Device setup', 'category_id' => $category->id, 'content' => 'Check the adapter.'];
    $this->get(route('kb.create'))->assertOk()->assertSee('Publish Article');
    $this->post(route('kb.store'), $draft + ['author_id' => 999])->assertSessionHasNoErrors();
    $article = KbArticle::sole();
    expect($article->author_id)->toBe($this->editor->id);

    $this->get(route('kb.show', $article))->assertOk()->assertSee('Check the adapter.');
    $this->get(route('kb.edit', $article))->assertOk()->assertSee('Device setup');
    $this->put(route('kb.update', $article), ['content' => 'Use <test>'] + $draft)->assertRedirectToRoute('kb.show', $article);
    $this->get(route('kb.show', $article))->assertOk()->assertSee('Use <test>')->assertDontSee('Use <test>', false);
    $this->post(route('kb.store'), ['category_id' => 999] + $draft)->assertSessionHasErrors('category_id');
});

test('readers can open published articles without authoring controls', function () {
    $category = KbCategory::create(['name' => 'Hardware', 'slug' => 'hardware']);
    $article = KbArticle::create([
        'title' => 'First steps', 'category_id' => $category->id, 'content' => 'A short guide.',
        'slug' => 'first-steps', 'author_id' => $this->editor->id,
    ]);
    $this->actingAs(User::factory()->create());
    $this->get(route('kb.index'))->assertOk()->assertSee('First steps')->assertDontSee('New Article')->assertDontSee('Delete Selected');
    $this->get(route('kb.show', $article))->assertOk()->assertSee('A short guide.')->assertDontSee('Edit Article');
    $this->get(route('kb.create'))->assertForbidden();
    $this->post(route('kb.store'))->assertForbidden();
    $this->get(route('kb.edit', $article))->assertForbidden();
    $this->put(route('kb.update', $article))->assertForbidden();
});

test('the new consumable request entry opens the consumables catalog', function () {
    $this->get(route('consumable-requests.create'))->assertRedirectToRoute('requestable-assets.catalog', ['type' => 'consumable']);
    $this->get(route('requestable-assets.catalog', ['type' => 'consumable']))->assertOk()->assertSee('consumable');
});
