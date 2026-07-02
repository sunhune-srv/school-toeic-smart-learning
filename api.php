<?php
    //====================================   incloud   ====================================
        // API 入口只需載入 api_init；其餘依賴與 backend/api/*.php 都由它統一處理。
        require_once __DIR__ . '/backend/core/api_init.php';
       
        
    //====================================   API 主控   ====================================
        $root_path = \ApiBootstrap\root_path(); //取得根路徑
        /* 共用 Router 預設值由 make_router() 提供，這裡只保留 API 專屬 error log 路徑。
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
        \ApiBootstrap\init_request_context('api');
        $rt = \ApiBootstrap\make_api_router($root_path . 'backend/logs/php-error.log', \ApiBootstrap\router_security_options());

    //====================================   設定參數   ====================================
        // 自訂 404 / 405 / 500 回應（可省略）
        $rt->setNotFound(function(): void {
            \ApiBootstrap\log_event('security', 'api_route_not_found', ['level' => 'notice']);
            \ShTools\http::response_http(404, ['status'=>false,'msg'=>'Not Found','request_id'=>\ApiBootstrap\request_id()], true);
        });
        $rt->setMethodNotAllowed(function(array $allow): void {
            \ApiBootstrap\log_event('security', 'api_method_not_allowed', ['level' => 'notice', 'allow' => $allow]);
            \ShTools\http::response_http(405, ['status'=>false,'msg'=>'Method Not Allowed','allow'=>$allow,'request_id'=>\ApiBootstrap\request_id()], true, ['Allow'=>implode(',', $allow)]);
        });
        $rt->setError(function(Throwable $e){
            \ApiBootstrap\log_event('error', 'api_exception', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            error_log("[ROUTER_ERR] request_id=" . \ApiBootstrap\request_id() . " {$e->getMessage()}");
            \ShTools\http::response_http(500, ['status'=>false,'msg'=>'Server Error','request_id'=>\ApiBootstrap\request_id()], true);
        });

        //set sh_tools_lib log def path
        \ShTools\log :: setting(["dir" => $root_path . 'backend/logs/sh_php_oop_tools']);

    
    //====================================   設定routing   ====================================
        /*
            // 特定 API 使用 login policy
            $rt->post('/login', \ApiBootstrap\rate_protected('login', function (): void {
                // login logic
            }));

            // health check 不吃 route-level rate
            $rt->get('/health', \ApiBootstrap\rate_protected('none', function (): void {
                \ShTools\http::response_http(200, ['status' => true], true);
            })); 
        */
    
        $rt -> post("/test", function():void{
            $params  = $this->tail();     // 於URL的參數 如: URL www.example.com/test/a/b => ['a','b']
            $headers = $this->headers();  // 全部標頭（鍵小寫）
            
            \ShTools\http :: response_http(200, "success", true);
        });

        $rt -> post("/api_test", function():void{
            $params  = $this->tail();     // 於URL的參數 如: URL www.example.com/test/a/b => ['a','b']
            $headers = $this->headers();  // 全部標頭（鍵小寫）
            
            \ex_data\test();
        });

        //csrf token 註冊
        $rt->get('/csrf-token', function (): void {
            $token = $this->csrf_token(true); // true=每次請求都發新 token；false=重用最近有效 token
            \ShTools\http::response_http(
                200,
                ['csrf_token' => $token],
                true,
                ['Cache-Control' => 'no-store']
            );
        });

        // TOEIC App API v1: App 端只使用 GET / POST。
        $rt->post('/v1/auth/register', \ApiBootstrap\rate_protected('login', function (): void {
            \toeic_app_api\auth_register();
        }));
        $rt->post('/v1/auth/login', \ApiBootstrap\rate_protected('login', function (): void {
            \toeic_app_api\auth_login();
        }));
        $rt->get('/v1/auth/status', function (): void {
            \toeic_app_api\auth_status();
        });
        $rt->post('/v1/auth/logout', function (): void {
            \toeic_app_api\auth_logout();
        });
        $rt->post('/v1/auth/logout-all', function (): void {
            \toeic_app_api\auth_logout_all();
        });

        $rt->get('/v1/user/me', function (): void {
            \toeic_app_api\user_me_get();
        });
        $rt->post('/v1/user/me', function (): void {
            \toeic_app_api\user_me_update();
        });
        $rt->post('/v1/user/password', function (): void {
            \toeic_app_api\user_password_update();
        });
        $rt->get('/v1/user/preferences', function (): void {
            \toeic_app_api\preferences_get();
        });
        $rt->post('/v1/user/preferences', function (): void {
            \toeic_app_api\preferences_update();
        });
        $rt->get('/v1/user/devices', function (): void {
            \toeic_app_api\user_devices_get();
        });
        $rt->post('/v1/user/devices/revoke', function (): void {
            \toeic_app_api\user_device_revoke();
        });

        $rt->get('/v1/home/summary', function (): void {
            \toeic_app_api\home_summary();
        });
        $rt->post('/v1/study-sessions/heartbeat', function (): void {
            \toeic_app_api\study_heartbeat();
        });

        $rt->post('/v1/vocabulary/sets', function (): void {
            \toeic_app_api\vocabulary_sets_create();
        });
        $rt->get('/v1/vocabulary/current', function (): void {
            \toeic_app_api\vocabulary_current();
        });
        $rt->post('/v1/vocabulary/practice/attempts', function (): void {
            \toeic_app_api\vocabulary_attempt_create();
        });
        $rt->post('/v1/vocabulary/practice/submit', function (): void {
            \toeic_app_api\vocabulary_attempt_submit();
        });

        $rt->get('/v1/reading/articles', function (): void {
            \toeic_app_api\reading_articles();
        });
        $rt->get('/v1/reading/article', function (): void {
            \toeic_app_api\reading_article();
        });
        $rt->get('/v1/reading/assets/image', function (): void {
            \toeic_app_api\reading_asset_stream($this->tail());
        });
        $rt->post('/v1/reading/progress', function (): void {
            \toeic_app_api\reading_progress_save();
        });

        $rt->get('/v1/listening/items', function (): void {
            \toeic_app_api\listening_items_get();
        });
        $rt->post('/v1/listening/attempts', function (): void {
            \toeic_app_api\listening_attempt_create();
        });
        $rt->get('/v1/listening/attempt', function (): void {
            \toeic_app_api\listening_attempt_get();
        });
        $rt->get('/v1/listening/assets/audio', function (): void {
            \toeic_app_api\listening_asset_stream('audio', $this->tail());
        });
        $rt->get('/v1/listening/assets/image', function (): void {
            \toeic_app_api\listening_asset_stream('image', $this->tail());
        });
        $rt->post('/v1/listening/submit', function (): void {
            \toeic_app_api\listening_attempt_submit();
        });
        $rt->get('/v1/listening/progress/summary', function (): void {
            \toeic_app_api\listening_progress_summary();
        });

        $rt->post('/v1/practice/attempts', function (): void {
            \toeic_app_api\practice_attempt_create();
        });
        $rt->get('/v1/practice/attempt', function (): void {
            \toeic_app_api\practice_attempt_get();
        });
        $rt->get('/v1/practice/assets/image', function (): void {
            \toeic_app_api\practice_asset_stream($this->tail());
        });
        $rt->post('/v1/practice/submit', function (): void {
            \toeic_app_api\practice_attempt_submit();
        });
        $rt->get('/v1/practice/history', function (): void {
            \toeic_app_api\practice_history();
        });

        $rt->get('/v1/wrong-questions', function (): void {
            \toeic_app_api\wrong_questions();
        });
        $rt->post('/v1/wrong-questions/practice', function (): void {
            \toeic_app_api\wrong_questions_practice();
        });

        $rt->get('/v1/progress/summary', function (): void {
            \toeic_app_api\progress_summary();
        });
        $rt->get('/v1/progress/question-stats', function (): void {
            \toeic_app_api\progress_question_stats();
        });

        $rt->get('/v1/daily-task/today', function (): void {
            \toeic_daily_task_api\today();
        });
        $rt->get('/v1/daily-task/history', function (): void {
            \toeic_daily_task_api\history();
        });
        $rt->get('/v1/daily-task/rules', function (): void {
            \toeic_daily_task_api\rules();
        });
        $rt->post('/v1/daily-task/preference', function (): void {
            \toeic_daily_task_api\preference();
        });
        $rt->post('/v1/daily-task/recalculate', function (): void {
            \toeic_daily_task_api\recalculate();
        });

        // TOEIC content admin API: protected by Bearer token + X-Admin-Token + config content_admin.update_content.
        $rt->post('/v1/admin/content/assets/upload', function (): void {
            \toeic_content_admin_api\assets_upload();
        });
        $rt->post('/v1/admin/content/vocabulary/import', function (): void {
            \toeic_content_admin_api\vocabulary_import();
        });
        $rt->post('/v1/admin/content/reading/import', function (): void {
            \toeic_content_admin_api\reading_import();
        });
        $rt->post('/v1/admin/content/listening/import', function (): void {
            \toeic_content_admin_api\listening_import();
        });
        $rt->post('/v1/admin/content/practice/import', function (): void {
            \toeic_content_admin_api\practice_import();
        });

    //==================================== 執行route ====================================
        $rt->dispatch(); //執行路由

?>
