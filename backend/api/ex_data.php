<?php
    namespace ex_data;

    /* ------------ 設定參數 ------------*/
        //[$root_path, $config, $sql, $mailer] = \ApiBootstrap\app();  //取得共用物件，需在function中使用 global 來使用

    /* ------------ function ------------*/
        function test()
        {
            \ShTools\log :: write("[example api]: example testing success.");
            \ShTools\http :: response_http(200, "success_api", true);
        }
    
?>
