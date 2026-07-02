<?php
    //====================================   include   ====================================
        // View 入口只需載入 view_init；共用依賴會由 base_init 統一處理。
        require_once __DIR__ . '/backend/core/view_init.php';

    //====================================   View Router  ====================================
        /* 路由規則：
            1) .htaccess 會把非 /api 的請求導向 view.php
            2) Router 採「最長前綴」匹配：/show_test 會優先於 /
            3) / 路由作為全域 GET 入口，交由 view_try_serve() 決定輸出內容
            4) 未命中時會用 setNotFound() 回傳 error_page
        */
        $root_path = \ApiBootstrap\root_path();
        $view_root = $root_path . 'frontend' . DIRECTORY_SEPARATOR;
        $error_root = $root_path . 'error_page' . DIRECTORY_SEPARATOR;
        /* 共用 Router 預設值由 make_router() 提供，這裡只保留前台專屬 error log 路徑。
            * make_router($errorLog, $opt) 參數說明：
                * 1. $errorLog(string)：Router 內部錯誤記錄檔路徑，不同入口可指定不同 log 檔。
                * 2. $opt['strict_types'](bool)：寫入 Router 設定值供內部流程參考，不能動態改變 declare(strict_types=1)。
                * 3. $opt['timezone'](string)：設定 Router 初始化時要使用的預設時區。
                * 4. $opt['session'](bool)：是否在 Router 初始化流程中啟用 session 相關設定。
                * 5. $opt['session_lifetime'](int)：session 存活秒數，會同步套用到 Router 設定與 configureSessionLifetime()。
                * 6. $opt['display_log'](bool)：是否顯示 Router 內部除錯資訊；正式環境通常維持 false。
                * 7. $opt['install_global_exception_handler'](bool)：是否安裝全域未捕捉例外處理器。
                * 8. $opt['enable_cors'](bool)：是否啟用 CORS middleware。
                * 9. $opt['cors_policy'](array)：CORS 設定陣列，會傳入 enable_cors()。
                * 10. $opt['enable_csrf'](bool)：是否啟用 CSRF middleware。
                * 11. $opt['csrf_policy'](array)：CSRF 設定陣列，會傳入 enable_csrf()。
        */
        \ApiBootstrap\init_request_context('view');
        $rt = \ApiBootstrap\make_router($root_path . 'backend/logs/php-frontend-error.log', \ApiBootstrap\router_security_options());

        // Root 預設導向：設定成 '/ex_topmenu' 或其他註冊路由；留空則用第一個註冊路由
        $view_root_redirect = ''; // 根路徑 預設導向
        $view_routes = [];

    //====================================   helpers   ====================================
        // 是否為 HEAD 請求
        function view_is_head(): bool
        {
            return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD';
        }

        // 副檔名 -> Content-Type
        function view_mime(string $ext): string
        {
            $ext = strtolower($ext);
            return match ($ext) {
                'html', 'htm' => 'text/html; charset=utf-8',
                'css' => 'text/css; charset=utf-8',
                'js' => 'application/javascript; charset=utf-8',
                'json' => 'application/json; charset=utf-8',
                'txt' => 'text/plain; charset=utf-8',
                'svg' => 'image/svg+xml',
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'ico' => 'image/x-icon',
                'woff' => 'font/woff',
                'woff2' => 'font/woff2',
                'ttf' => 'font/ttf',
                'otf' => 'font/otf',
                default => '',
            };
        }

        function view_send_html(string $html, int $status = 200): void
        {
            if (!headers_sent()) {
                http_response_code($status);
                \ApiBootstrap\apply_security_headers();
                header('Content-Type: text/html; charset=utf-8');
            }
            if (view_is_head()) exit;
            echo $html;
            exit;
        }

        // 回傳靜態檔案（css/js/img/font...）
        function view_send_file(string $path, string $mime, int $status = 200): void
        {
            if (!headers_sent()) {
                http_response_code($status);
                \ApiBootstrap\apply_security_headers();
                header('Content-Type: ' . $mime);
                header('Content-Length: ' . filesize($path));
            }
            if (view_is_head()) exit;
            readfile($path);
            exit;
        }

        // 讀取 view：php 用 output buffer；html 直接讀檔
        function view_render_file(string $path, array $vars = []): string
        {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($ext === 'php') {
                extract($vars, EXTR_SKIP);
                ob_start();
                include $path;
                return ob_get_clean();
            }
            $raw = file_get_contents($path);
            if ($raw === false) {
                throw new RuntimeException('failed to read view file: ' . $path);
            }
            return $raw;
        }

        // cache base realpath，避免重複 I/O
        function view_base_real(string $base): ?string
        {
            static $cache = [];
            if (!isset($cache[$base])) {
                $cache[$base] = realpath($base) ?: null;
            }
            return $cache[$base];
        }

        // 路徑安全檢查：禁止 ../ 與空字元，只允許 base 內檔案
        function view_safe_file(string $base, string $rel): ?string
        {
            $rel = str_replace('\\', '/', $rel);
            $rel = ltrim($rel, '/');
            $rel = preg_replace('#/+#', '/', $rel);
            $rel = rtrim($rel, '/');
            if ($rel === '') return null;
            if (str_contains($rel, "\0")) return null;
            if (preg_match('#(^|/)\.\.(?:/|$)#', $rel)) return null;

            $full = $base . $rel;
            if (!is_file($full)) return null;

            $real = realpath($full);
            $base_real = view_base_real($base);
            if ($real === false || $base_real === null) return null;
            if (!str_starts_with($real, $base_real . DIRECTORY_SEPARATOR) && $real !== $base_real) return null;
            return $real;
        }

        // 解析路徑：支援無副檔名與 index.*（優先 index，再退回同名檔）
        function view_find_file(string $base, string $rel): ?string
        {
            $rel = str_replace('\\', '/', $rel);
            $rel = ltrim($rel, '/');
            $rel = preg_replace('#/+#', '/', $rel);
            $rel = rtrim($rel, '/');

            if ($rel === '') {
                $candidates = ['index.php', 'index.html'];
            } else {
                $has_ext = pathinfo($rel, PATHINFO_EXTENSION) !== '';
                if ($has_ext) {
                    $candidates = [$rel];
                } else {
                    $candidates = [
                        $rel . '/index.php',
                        $rel . '/index.html',
                        $rel . '.php',
                        $rel . '.html',
                    ];
                }
            }

            foreach ($candidates as $c) {
                $real = view_safe_file($base, $c);
                if ($real !== null) return $real;
            }
            return null;
        }

        // layout 組合：優先使用與 page 同資料夾內的 _layout.php / _top_menu.php / _side_menu.php
        function view_render_layout(string $view_root, string $page_rel, array $vars = []): string
        {
            $page_path = view_safe_file($view_root, $page_rel);
            if ($page_path === null) {
                return '';
            }

            $content = view_render_file($page_path, $vars);
            $page_dir = trim(str_replace('\\', '/', dirname($page_rel)), '/');
            $layout_rel = $page_dir === '' ? '_layout.php' : ($page_dir . '/_layout.php');
            $top_rel = $page_dir === '' ? '_top_menu.php' : ($page_dir . '/_top_menu.php');
            $side_rel = $page_dir === '' ? '_side_menu.php' : ($page_dir . '/_side_menu.php');

            $top_path = view_safe_file($view_root, $top_rel);
            $side_path = view_safe_file($view_root, $side_rel);
            $top_html = $top_path ? view_render_file($top_path, $vars) : '';
            $side_html = $side_path ? view_render_file($side_path, $vars) : '';

            $layout_path = view_safe_file($view_root, $layout_rel);
            if ($layout_path) {
                return view_render_file($layout_path, array_merge($vars, [
                    'top_menu' => $top_html,
                    'side_menu' => $side_html,
                    'content' => $content,
                ]));
            }
            return $top_html . $side_html . $content;
        }

        // 統一錯誤輸出（先用 error_page 的靜態頁）
        function view_render_error(int $status, string $error_root, ?string $message = null): void
        {
            $file = $error_root . "error_{$status}.html";
            if (is_file($file)) {
                $html = file_get_contents($file);
                view_send_html($html, $status);
            }

            $safe_msg = htmlspecialchars($message ?? "Error {$status}", ENT_QUOTES, 'UTF-8');
            $html = "<!doctype html><meta charset=\"utf-8\"><title>{$safe_msg}</title><h1>{$safe_msg}</h1>";
            view_send_html($html, $status);
        }

        // 依 request URI 找檔案並回應（回傳 true=已輸出, false=找不到）
        function view_try_serve(string $request_uri, string $view_root, string $error_root): bool
        {
            $path = parse_url($request_uri, PHP_URL_PATH) ?? '/';
            $path = rawurldecode($path);
            $path = ltrim($path, '/');

            $base = $view_root;
            if (str_starts_with($path, 'frontend/')) {
                $path = substr($path, strlen('frontend/'));
            } elseif (str_starts_with($path, 'error_page/')) {
                $base = $error_root;
                $path = substr($path, strlen('error_page/'));
            }

            $real = view_find_file($base, $path);
            if ($real === null) return false;

            $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
            if ($ext === 'php') {
                \ApiBootstrap\log_event('security', 'view_php_fallback_blocked', [
                    'level' => 'warning',
                    'target' => $real,
                ]);
                view_render_error(403, $error_root, 'Forbidden');
            }
            if ($ext === 'html' || $ext === 'htm') {
                if ($base === $view_root) {
                    $base_real = view_base_real($base);
                    if ($base_real !== null) {
                        $rel = ltrim(str_replace('\\', '/', substr($real, strlen($base_real))), '/');
                        $html = view_render_layout($view_root, $rel);
                        if ($html !== '') {
                            view_send_html($html);
                        }
                    }
                }
                $html = view_render_file($real);
                view_send_html($html);
            }

            $mime = view_mime($ext);
            if ($mime === '') {
                \ApiBootstrap\log_event('security', 'view_static_extension_blocked', [
                    'level' => 'warning',
                    'extension' => $ext,
                    'target' => $real,
                ]);
                view_render_error(403, $error_root, 'Forbidden');
            }
            view_send_file($real, $mime);
            return true;
        }

        // 註冊 view 路由（加入到預設導向列表）
        function view_register_route(\ShTools\Router $rt, string $path, string $page_rel, array $vars = []): void
        {
            global $view_root, $error_root, $view_routes;
            $view_routes[] = $path;

            $rt->get($path, function() use ($page_rel, $vars, $view_root, $error_root): void {
                try {
                    $html = view_render_layout($view_root, $page_rel, $vars);
                    if ($html === '') {
                        throw new RuntimeException('path not found');
                    }
                    view_send_html($html);
                } catch (Throwable $e) {
                    if ($e->getMessage() === 'path not found') {
                        view_render_error(404, $error_root, 'error_404.html');
                    }
                    \ApiBootstrap\log_event('error', 'view_exception', [
                        'exception' => $e::class,
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);
                    error_log('[VIEW_ERR] request_id=' . \ApiBootstrap\request_id() . ' ' . $e->getMessage());
                    view_render_error(500, $error_root, 'Server Error');
                }
            });
        }

    //====================================   routes   ====================================
        //預設路由註冊
            $view_fallback_handler = function(): void {
                global $view_root, $error_root, $view_routes, $view_root_redirect;
                $req_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
                if ($req_path === '' || $req_path === '/') {
                    $target = $view_root_redirect !== '' ? $view_root_redirect : ($view_routes[0] ?? '');
                    if ($target !== '') {
                        if (!headers_sent()) {
                            header('Location: ' . $target, true, 302);
                        }
                        exit;
                    }
                    view_render_error(404, $error_root, 'Not Found');
                }
                try {
                    if (view_try_serve($_SERVER['REQUEST_URI'] ?? '/', $view_root, $error_root)) {
                        return;
                    }
                    throw new RuntimeException('path not found');
                } catch (Throwable $e) {
                    if ($e->getMessage() === 'path not found') {
                        view_render_error(404, $error_root, 'Not Found');
                    }
                    \ApiBootstrap\log_event('error', 'view_exception', [
                        'exception' => $e::class,
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);
                    error_log('[VIEW_ERR] request_id=' . \ApiBootstrap\request_id() . ' ' . $e->getMessage());
                    view_render_error(500, $error_root, 'Server Error');
                }
            };
            $rt->get('/', $view_fallback_handler);
            $rt->head('/', $view_fallback_handler);
    
        //路由註冊  範例: view_register_route($rt, "URL路徑", "實際檔案位置");
            view_register_route($rt, '/show_test', 'ex_show_test/index.html');
            view_register_route($rt, '/ex_topmenu', 'ex_show_topmenu/index.html');
            view_register_route($rt, '/ex_sitemenu', 'ex_show_sitemenu/index.html');

    //====================================   errors   ====================================
        $rt->setNotFound(function() use ($view_root, $error_root): void {
            $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
            if (in_array($method, ['GET', 'HEAD'], true)) {
                try {
                    if (view_try_serve($_SERVER['REQUEST_URI'] ?? '/', $view_root, $error_root)) {
                        return;
                    }
                    throw new RuntimeException('path not found');
                } catch (Throwable $e) {
                    if ($e->getMessage() === 'path not found') {
                        view_render_error(404, $error_root, 'Not Found');
                    }
                    \ApiBootstrap\log_event('error', 'view_exception', [
                        'exception' => $e::class,
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ]);
                    error_log('[VIEW_ERR] request_id=' . \ApiBootstrap\request_id() . ' ' . $e->getMessage());
                    view_render_error(500, $error_root, 'Server Error');
                }
            }
            view_render_error(404, $error_root, 'Not Found');
        });

        $rt->setMethodNotAllowed(function(array $allow) use ($error_root): void {
            \ApiBootstrap\log_event('security', 'view_method_not_allowed', ['level' => 'notice', 'allow' => $allow]);
            view_render_error(405, $error_root, 'Method Not Allowed: ' . implode(',', $allow));
        });

        $rt->setError(function(Throwable $e) use ($error_root): void {
            \ApiBootstrap\log_event('error', 'view_exception', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            error_log("[VIEW_ERR] request_id=" . \ApiBootstrap\request_id() . " {$e->getMessage()}");
            view_render_error(500, $error_root, 'Server Error');
        });

    //====================================   dispatch   ====================================
        $rt->dispatch();

?>
