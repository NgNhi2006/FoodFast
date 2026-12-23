<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\ShopJournal;
use Database\Seeders\BepSomJournalSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShopJournalTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('foodfast_v2_test', DB::connection()->getDatabaseName());
    }

    private function postRecord(array $fields = []): int
    {
        return DB::table('shop_posts')->insertGetId($fields + ['title' => 'Chuyện kiểm thử', 'body' => "Đoạn mở đầu.\n\n## Đề mục của bài\n\nNội dung chi tiết.", 'status' => 'published', 'category' => 'chuyen-trong-bep', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_six_starter_articles_are_published_without_duplicates_or_overwriting_edits(): void
    {
        $this->seed(BepSomJournalSeeder::class);
        $post = DB::table('shop_posts')->where('slug', 'vi-sao-tiem-mang-ten-bep-som')->first();
        DB::table('shop_posts')->where('id', $post->id)->update(['title' => 'Tiêu đề chủ quán đã sửa']);
        $this->seed(BepSomJournalSeeder::class);
        $this->assertSame(6, DB::table('shop_posts')->whereNotNull('slug')->count());
        $this->assertDatabaseHas('shop_posts', ['id' => $post->id, 'title' => 'Tiêu đề chủ quán đã sửa', 'status' => 'published']);
    }

    public function test_topics_featured_article_empty_state_and_legacy_links(): void
    {
        $featured = $this->postRecord(['title' => 'Chuyện được chọn', 'featured' => true]);
        $meal = $this->postRecord(['title' => 'Gợi ý chọn bánh', 'category' => 'an-gi-hom-nay']);
        $this->postRecord(['title' => 'Bài chưa xuất bản', 'status' => 'draft']);
        $this->postRecord(['title' => 'Bài đã gỡ', 'status' => 'withdrawn']);
        $this->get('/chuyen-bep-som')->assertOk()->assertSee('Chuyện Bếp Sớm')->assertDontSee('Bài chưa xuất bản')->assertDontSee('Bài đã gỡ')->assertViewHas('featuredArticle', fn ($post) => $post->id === $featured);
        $this->get('/chuyen-bep-som?chu-de=an-gi-hom-nay')->assertOk()->assertSee('Gợi ý chọn bánh')->assertDontSee('Chuyện được chọn');
        $this->get('/chuyen-bep-som?chu-de=mon-moi')->assertOk()->assertSee('Chưa có bài trong chủ đề này');
        $this->get('/tin-tuc')->assertOk()->assertSee('Chuyện được chọn');
        $this->get('/tin-tuc/'.$meal)->assertOk()->assertSee('Gợi ý chọn bánh');
    }

    public function test_article_formats_headings_escapes_content_and_only_links_visible_products(): void
    {
        $product = Product::sellable()->firstOrFail();
        $id = $this->postRecord(['body' => "Mở đầu.\n\n## Đề mục của bài\n\n<script>alert(1)</script>", 'related_products' => json_encode([$product->masp])]);
        $this->get('/chuyen-bep-som/'.$id)->assertOk()->assertSee('<h2 id="bai-viet-phan-1">Đề mục của bài</h2>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertSee('Các món trong câu chuyện')->assertSee($product->tensp);
        $product->update(['enable' => 0]);
        $this->get('/chuyen-bep-som/'.$id)->assertOk()->assertDontSee('Các món trong câu chuyện');
        DB::table('shop_posts')->where('id', $id)->update(['status' => 'draft']);
        $this->get('/chuyen-bep-som/'.$id)->assertNotFound();
    }

    public function test_pagination_retains_the_selected_topic(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->postRecord(['title' => 'Gợi ý thứ '.$i, 'category' => 'an-gi-hom-nay']);
        }
        $this->get('/chuyen-bep-som?chu-de=an-gi-hom-nay')->assertOk()->assertViewHas('articles', fn ($posts) => $posts->count() === 9 && str_contains($posts->nextPageUrl(), 'chu-de=an-gi-hom-nay'));
        $this->get('/chuyen-bep-som?chu-de=an-gi-hom-nay&page=2')->assertOk()->assertViewHas('articles', fn ($posts) => $posts->count() === 1 && $posts->total() === 10)->assertSee('Trang 2 / 2');
    }

    public function test_editorial_metadata_has_history_stale_edit_protection_and_restore(): void
    {
        DB::table('taikhoan')->where('tendangnhap', 'bac11')->update(['role' => 'admin', 'operational_role' => null, 'enable' => 1, 'session_version' => 1, 'password_change_required' => 0]);
        $this->withSession(['user' => 'bac11', 'auth_version' => 1]);
        $id = $this->postRecord(['excerpt' => 'Lời dẫn ban đầu']);
        $post = DB::table('shop_posts')->where('id', $id)->first();
        $data = ['action' => 'post_save', 'post_id' => $id, 'post_version' => ShopJournal::version($post), 'title' => $post->title, 'body' => $post->body, 'status' => 'published', 'category' => 'an-gi-hom-nay', 'excerpt' => 'Lời dẫn đã sửa', 'featured' => 1, 'related_products' => []];
        $this->post('/quan-tri/content/save', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shop_posts', ['id' => $id, 'category' => 'an-gi-hom-nay', 'excerpt' => 'Lời dẫn đã sửa']);
        $this->post('/quan-tri/content/save', $data)->assertSessionHasErrors('order');
        $revision = DB::table('shop_post_revisions')->where('post_id', $id)->first();
        $this->post('/quan-tri/content/save', ['action' => 'post_restore', 'revision' => $revision->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('shop_posts', ['id' => $id, 'category' => 'chuyen-trong-bep', 'excerpt' => 'Lời dẫn ban đầu', 'status' => 'draft']);
        $this->get('/quan-tri/content')->assertOk()->assertSee('Chuyện Bếp Sớm · Bài viết');
    }
}
