<?php
require_once 'config.php';
$logged_in = isLoggedIn();
?>
<!DOCTYPE html>
<html lang="<?php echo html_lang(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(__('manual_title')); ?></title>
    <link rel="stylesheet" href="style.css?v=20260731j">
    <style>
        .manual-page.container {
            max-width: none;
            width: 100%;
        }
        .manual-wrap {
            width: 100%;
            max-width: none;
            margin: 0;
        }
        .manual-hero {
            background: rgba(255,255,255,0.96);
            border-radius: 20px;
            padding: 32px 28px;
            margin-bottom: 18px;
            box-shadow: 0 10px 30px rgba(74, 159, 232, 0.12);
            border: 1px solid rgba(255, 107, 157, 0.15);
        }
        .manual-hero h1 {
            color: #333;
            text-align: left;
            font-size: 2em;
            margin: 0 0 12px;
            text-shadow: none;
            background: linear-gradient(135deg, #ff6b9d 0%, #4a9fe8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .manual-hero p {
            color: #555;
            line-height: 1.6;
            margin: 0;
            max-width: 900px;
        }
        .manual-layout {
            display: flex;
            flex-direction: column;
            gap: 18px;
            width: 100%;
        }
        .manual-toc {
            position: sticky;
            top: 12px;
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px 14px;
            background: rgba(255,255,255,0.97);
            border-radius: 16px;
            padding: 14px 18px;
            box-shadow: 0 8px 24px rgba(74, 159, 232, 0.12);
            border: 1px solid rgba(255, 107, 157, 0.12);
            backdrop-filter: blur(8px);
        }
        .manual-toc h3 {
            margin: 0;
            font-size: 1em;
            border-bottom: none;
            padding: 0;
            color: #ff6b9d;
            flex-shrink: 0;
        }
        .manual-toc-links {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            flex: 1;
        }
        .manual-toc a {
            display: inline-flex;
            align-items: center;
            color: #4a9fe8;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.92em;
            background: #f3f9ff;
            border: 1px solid #d6ebff;
            white-space: nowrap;
        }
        .manual-toc a:hover {
            background: #fff0f5;
            border-color: #ffc2d4;
            color: #ff6b9d;
        }
        .manual-main {
            width: 100%;
        }
        .manual-section {
            background: rgba(255,255,255,0.96);
            border-radius: 16px;
            padding: 26px 28px;
            margin-bottom: 18px;
            box-shadow: 0 8px 24px rgba(74, 159, 232, 0.1);
            scroll-margin-top: 90px;
        }
        .manual-section h2 {
            margin-top: 0;
            border-bottom: 2px solid #ffe4ef;
            padding-bottom: 10px;
            font-size: 1.35em;
        }
        .manual-section h3 {
            border-bottom: none;
            padding: 0;
            margin: 18px 0 8px;
            font-size: 1.08em;
            color: #4a9fe8;
        }
        .manual-section p, .manual-section li {
            color: #444;
            line-height: 1.65;
        }
        .manual-section ul {
            margin: 8px 0 0 1.2em;
        }
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 12px;
            margin-top: 14px;
        }
        .feature-card {
            background: linear-gradient(135deg, #fff7fb 0%, #f3f9ff 100%);
            border: 1px solid rgba(255, 107, 157, 0.18);
            border-radius: 12px;
            padding: 14px 16px;
            color: #333;
            font-weight: 600;
            font-size: 0.95em;
        }
        .manual-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 18px;
        }
        .step-block {
            background: #fafcff;
            border-left: 4px solid #4a9fe8;
            border-radius: 0 10px 10px 0;
            padding: 12px 14px;
            margin: 12px 0;
        }
        .step-block.host {
            border-left-color: #ff6b9d;
        }
        @media (max-width: 640px) {
            .manual-toc-links {
                flex-wrap: nowrap;
                overflow-x: auto;
                padding-bottom: 4px;
                -webkit-overflow-scrolling: touch;
            }
        }
    </style>
</head>
<body>
    <div class="container manual-page manual-wrap">
        <div class="navbar">
            <div>
                <strong><?php echo htmlspecialchars(__('manual_heading')); ?></strong>
            </div>
            <div>
                <?php echo lang_switcher_html(); ?>
                <a href="manual.php"><?php echo htmlspecialchars(__('nav_manual')); ?></a>
                <?php if ($logged_in): ?>
                    <a href="index.php"><?php echo htmlspecialchars(__('manual_go_home')); ?></a>
                    <a href="javascript:void(0)" onclick="typeof showJoinRoomModal==='function'&&showJoinRoomModal()"><?php echo htmlspecialchars(__('nav_join_room')); ?></a>
                    <a href="logout.php"><?php echo htmlspecialchars(__('nav_logout')); ?></a>
                <?php else: ?>
                    <a href="login.php"><?php echo htmlspecialchars(__('manual_go_login')); ?></a>
                    <a href="join.php"><?php echo htmlspecialchars(__('nav_join_room')); ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="manual-hero">
            <h1>📖 <?php echo htmlspecialchars(__('manual_heading')); ?></h1>
            <p><?php echo htmlspecialchars(__('manual_intro')); ?></p>
            <div class="manual-actions">
                <?php if ($logged_in): ?>
                    <a class="btn btn-primary" href="index.php"><?php echo htmlspecialchars(__('manual_go_home')); ?></a>
                <?php else: ?>
                    <a class="btn btn-primary" href="login.php"><?php echo htmlspecialchars(__('manual_go_login')); ?></a>
                <?php endif; ?>
                <a class="btn btn-secondary" href="<?php echo $logged_in ? 'javascript:void(0)' : 'join.php'; ?>" <?php echo $logged_in ? 'onclick="typeof showJoinRoomModal===\'function\'&&showJoinRoomModal()"' : ''; ?>>
                    <?php echo htmlspecialchars(__('nav_join_room')); ?>
                </a>
            </div>
        </div>

        <div class="manual-layout">
            <nav class="manual-toc" aria-label="<?php echo htmlspecialchars(__('manual_toc')); ?>">
                <h3><?php echo htmlspecialchars(__('manual_toc')); ?></h3>
                <div class="manual-toc-links">
                    <a href="#overview"><?php echo htmlspecialchars(__('manual_toc_overview')); ?></a>
                    <a href="#account"><?php echo htmlspecialchars(__('manual_toc_account')); ?></a>
                    <a href="#host"><?php echo htmlspecialchars(__('manual_toc_host')); ?></a>
                    <a href="#player"><?php echo htmlspecialchars(__('manual_toc_player')); ?></a>
                    <a href="#scoring"><?php echo htmlspecialchars(__('manual_toc_scoring')); ?></a>
                    <a href="#tips"><?php echo htmlspecialchars(__('manual_toc_tips')); ?></a>
                </div>
            </nav>

            <div class="manual-main">
                <section class="manual-section" id="overview">
                    <h2><?php echo htmlspecialchars(__('manual_overview_title')); ?></h2>
                    <p><?php echo htmlspecialchars(__('manual_overview_desc')); ?></p>
                    <div class="feature-grid">
                        <div class="feature-card">🏠 <?php echo htmlspecialchars(__('manual_feat_rooms')); ?></div>
                        <div class="feature-card">❓ <?php echo htmlspecialchars(__('manual_feat_questions')); ?></div>
                        <div class="feature-card">📱 <?php echo htmlspecialchars(__('manual_feat_share')); ?></div>
                        <div class="feature-card">👥 <?php echo htmlspecialchars(__('manual_feat_live')); ?></div>
                        <div class="feature-card">⏱️ <?php echo htmlspecialchars(__('manual_feat_timer')); ?></div>
                        <div class="feature-card">🌐 <?php echo htmlspecialchars(__('manual_feat_i18n')); ?></div>
                    </div>
                </section>

                <section class="manual-section" id="account">
                    <h2><?php echo htmlspecialchars(__('manual_account_title')); ?></h2>
                    <h3><?php echo htmlspecialchars(__('manual_account_login')); ?></h3>
                    <p><?php echo htmlspecialchars(__('manual_account_login_desc')); ?></p>
                    <h3><?php echo htmlspecialchars(__('manual_account_register')); ?></h3>
                    <p><?php echo htmlspecialchars(__('manual_account_register_desc')); ?></p>
                    <h3><?php echo htmlspecialchars(__('manual_account_lang')); ?></h3>
                    <p><?php echo htmlspecialchars(__('manual_account_lang_desc')); ?></p>
                </section>

                <section class="manual-section" id="host">
                    <h2><?php echo htmlspecialchars(__('manual_host_title')); ?></h2>
                    <div class="step-block host">
                        <h3><?php echo htmlspecialchars(__('manual_host_step1_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_host_step1_desc')); ?></p>
                    </div>
                    <div class="step-block host">
                        <h3><?php echo htmlspecialchars(__('manual_host_step2_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_host_step2_desc')); ?></p>
                    </div>
                    <div class="step-block host">
                        <h3><?php echo htmlspecialchars(__('manual_host_step3_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_host_step3_desc')); ?></p>
                    </div>
                    <div class="step-block host">
                        <h3><?php echo htmlspecialchars(__('manual_host_step4_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_host_step4_desc')); ?></p>
                    </div>
                    <div class="step-block host">
                        <h3><?php echo htmlspecialchars(__('manual_host_step5_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_host_step5_desc')); ?></p>
                    </div>
                    <div class="step-block host">
                        <h3><?php echo htmlspecialchars(__('manual_host_step6_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_host_step6_desc')); ?></p>
                    </div>
                    <h3><?php echo htmlspecialchars(__('manual_host_dissolve')); ?></h3>
                    <p><?php echo htmlspecialchars(__('manual_host_dissolve_desc')); ?></p>
                </section>

                <section class="manual-section" id="player">
                    <h2><?php echo htmlspecialchars(__('manual_player_title')); ?></h2>
                    <div class="step-block">
                        <h3><?php echo htmlspecialchars(__('manual_player_step1_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_player_step1_desc')); ?></p>
                    </div>
                    <div class="step-block">
                        <h3><?php echo htmlspecialchars(__('manual_player_step2_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_player_step2_desc')); ?></p>
                    </div>
                    <div class="step-block">
                        <h3><?php echo htmlspecialchars(__('manual_player_step3_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_player_step3_desc')); ?></p>
                    </div>
                    <div class="step-block">
                        <h3><?php echo htmlspecialchars(__('manual_player_step4_title')); ?></h3>
                        <p><?php echo htmlspecialchars(__('manual_player_step4_desc')); ?></p>
                    </div>
                </section>

                <section class="manual-section" id="scoring">
                    <h2><?php echo htmlspecialchars(__('manual_scoring_title')); ?></h2>
                    <p><?php echo htmlspecialchars(__('manual_scoring_desc')); ?></p>
                    <p><?php echo htmlspecialchars(__('manual_scoring_tip')); ?></p>
                </section>

                <section class="manual-section" id="tips">
                    <h2><?php echo htmlspecialchars(__('manual_tips_title')); ?></h2>
                    <ul>
                        <li><?php echo htmlspecialchars(__('manual_tip_code')); ?></li>
                        <li><?php echo htmlspecialchars(__('manual_tip_waiting_only')); ?></li>
                        <li><?php echo htmlspecialchars(__('manual_tip_qr')); ?></li>
                        <li><?php echo htmlspecialchars(__('manual_tip_browser')); ?></li>
                    </ul>
                </section>
            </div>
        </div>
    </div>

    <?php if ($logged_in): ?>
        <?php include __DIR__ . '/includes/join_modal.php'; ?>
    <?php endif; ?>
    <?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
