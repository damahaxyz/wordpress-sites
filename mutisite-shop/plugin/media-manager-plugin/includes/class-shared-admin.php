<?php
namespace MutisiteShop\MediaManager;

final class Shared_Admin {
    private const PAGE = 'mmp-shared-media';
    private const PREVIEW = 'mmp_shared_preview';
    private const DELETE = 'mmp_shared_delete';
    private const PER_PAGE = 30;

    public static function boot(): void {
        if (!is_multisite()) {
            return;
        }
        add_action('network_admin_menu', static function (): void {
            add_submenu_page('settings.php', '共享图片', '共享图片', 'manage_network', self::PAGE, [self::class, 'page']);
        });
        add_action('network_admin_edit_' . self::PREVIEW, [self::class, 'preview']);
        add_action('network_admin_edit_' . self::DELETE, [self::class, 'delete']);
    }

    private static function require_access(): void {
        if (!current_user_can('manage_network')) {
            wp_die('需要网络管理权限。', '', ['response' => 403]);
        }
    }

    private static function url(array $args = []): string {
        return add_query_arg(['page' => self::PAGE] + $args, network_admin_url('settings.php'));
    }

    private static function action_url(string $action): string {
        return add_query_arg('action', $action, network_admin_url('edit.php'));
    }

    private static function image(string $hash): void {
        $url = wp_nonce_url(add_query_arg('sha256', $hash, self::action_url(self::PREVIEW)), self::PREVIEW . ':' . $hash);
        printf('<img src="%s" width="72" height="72" loading="lazy" alt="" style="object-fit:contain">', esc_url($url));
    }

    public static function page(): void {
        self::require_access();
        echo '<div class="wrap"><h1>共享图片</h1>';
        if (isset($_GET['deleted'])) {
            echo '<div class="notice notice-success"><p>共享原图及可清理的关联缩略图已删除。</p></div>';
        }
        $confirm = $_GET['confirm'] ?? null;
        if (Shared_Storage::valid_hash($confirm)) {
            self::confirmation($confirm);
            echo '</div>';
            return;
        }

        $hashes = Shared_Storage::hashes();
        $search = is_string($_GET['s'] ?? null) ? strtolower(sanitize_text_field(wp_unslash($_GET['s']))) : '';
        if ($search !== '') {
            $hashes = array_values(array_filter($hashes, static fn($hash) => str_contains($hash, $search)));
        }
        $page_count = max(1, (int) ceil(count($hashes) / self::PER_PAGE));
        $requested = is_scalar($_GET['paged'] ?? null) ? absint($_GET['paged']) : 1;
        $page = min($page_count, max(1, $requested));
        $visible = array_slice($hashes, ($page - 1) * self::PER_PAGE, self::PER_PAGE);
        $references = Shared_Storage::references($visible);
        ?>
        <p>按 SHA-256 查找共享原图。引用店铺数按仍保有该图附件的店铺计算。</p>
        <form method="get" action="<?php echo esc_url(network_admin_url('settings.php')); ?>">
            <input type="hidden" name="page" value="<?php echo esc_attr(self::PAGE); ?>">
            <label class="screen-reader-text" for="mmp-shared-search">搜索 SHA-256</label>
            <input type="search" name="s" id="mmp-shared-search" placeholder="SHA-256" value="<?php echo esc_attr($search); ?>">
            <?php submit_button('搜索', 'secondary', '', false); ?>
        </form>
        <?php if (is_wp_error($references)) { ?>
            <div class="notice notice-error"><p><?php echo esc_html($references->get_error_message()); ?></p></div>
        <?php } else { ?>
            <table class="widefat striped" style="margin-top:1em">
                <thead><tr><th scope="col">图片</th><th scope="col">SHA-256</th><th scope="col">引用店铺</th><th scope="col">操作</th></tr></thead>
                <tbody>
                <?php foreach ($visible as $hash) { ?>
                    <tr>
                        <td><?php self::image($hash); ?></td>
                        <td><code style="overflow-wrap:anywhere"><?php echo esc_html($hash); ?></code></td>
                        <td><?php self::reference_list($references[$hash] ?? []); ?></td>
                        <td><?php if (empty($references[$hash])) { ?>
                            <a href="<?php echo esc_url(self::url(['confirm' => $hash])); ?>" class="button">删除…</a>
                        <?php } else { ?>请先解除店铺引用<?php } ?></td>
                    </tr>
                <?php } if (!$visible) { ?>
                    <tr><td colspan="4">没有找到共享图片。</td></tr>
                <?php } ?>
                </tbody>
            </table>
        <?php }
        if ($page_count > 1) {
            echo '<div class="tablenav"><div class="tablenav-pages">';
            echo wp_kses_post(paginate_links([
                'base' => self::url(['s' => $search]) . '&paged=%#%',
                'current' => $page, 'total' => $page_count, 'prev_text' => '上一页', 'next_text' => '下一页',
            ]) ?: '');
            echo '</div></div>';
        }
        echo '</div>';
    }

    private static function reference_list(array $site_ids): void {
        echo esc_html(count($site_ids) . ' 家');
        foreach ($site_ids as $id) {
            $site = get_site($id);
            if ($site) {
                printf('<br><a href="%s">%s</a>', esc_url(get_admin_url($id, 'upload.php')), esc_html($site->domain . $site->path));
            }
        }
    }

    private static function confirmation(string $hash): void {
        $references = Shared_Storage::references([$hash]);
        if (is_wp_error($references)) {
            echo '<p>' . esc_html($references->get_error_message()) . '</p>';
        } elseif (!empty($references[$hash])) {
            echo '<p>图片仍被以下店铺引用。</p>';
            self::reference_list($references[$hash]);
        } elseif (is_file(Shared_Storage::original_path($hash))) {
            self::image($hash);
            echo '<p><code>' . esc_html($hash) . '</code></p>';
            echo '<p>永久删除这张共享原图及其专属缩略图。其他原图仍在使用的缩略图会保留。</p>';
            printf('<form method="post" action="%s">', esc_url(self::action_url(self::DELETE)));
            wp_nonce_field(self::DELETE . ':' . $hash);
            printf('<input type="hidden" name="sha256" value="%s">', esc_attr($hash));
            submit_button('永久删除', 'delete', 'submit', false);
            echo '</form>';
        } else {
            echo '<p>找不到共享原图。</p>';
        }
        printf('<p><a href="%s">返回共享图片</a></p>', esc_url(self::url()));
    }

    public static function preview(): void {
        self::require_access();
        $hash = $_GET['sha256'] ?? null;
        if (!Shared_Storage::valid_hash($hash)) {
            wp_die('SHA-256 格式无效。', '', ['response' => 400]);
        }
        check_admin_referer(self::PREVIEW . ':' . $hash);
        $path = Shared_Storage::original_path($hash);
        if (!is_file($path) || is_link($path) || !($file = @fopen($path, 'rb'))) {
            wp_die('找不到共享原图。', '', ['response' => 404]);
        }
        $mime = wp_get_image_mime($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            fclose($file);
            wp_die('不支持预览此文件。', '', ['response' => 415]);
        }
        nocache_headers();
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        fpassthru($file);
        fclose($file);
        exit;
    }

    public static function delete(): void {
        self::require_access();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            wp_die('请通过后台确认表单提交。', '', ['response' => 405]);
        }
        $hash = $_POST['sha256'] ?? null;
        if (!Shared_Storage::valid_hash($hash)) {
            wp_die('SHA-256 格式无效。', '', ['response' => 400]);
        }
        check_admin_referer(self::DELETE . ':' . $hash);
        $result = Shared_Storage::delete_unused($hash);
        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()), '', [
                'response' => $result->get_error_data()['status'], 'back_link' => true,
            ]);
        }
        wp_safe_redirect(self::url(['deleted' => 1]));
        exit;
    }
}
