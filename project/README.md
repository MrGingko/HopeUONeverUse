# GHOSTNET × HELIX

两套风格完全不同的 PHP 登录验证界面：一套是赛博终端 / HUD 风格，另一套是酸性色 + 瑞士粗野主义风格。两个页面都使用原生 PHP、CSS、JavaScript，没有构建步骤，也没有外部 CDN 依赖。

| 风格 01 · GHOSTNET | 风格 02 · HELIX |
| --- | --- |
| 深色黑客终端、实时信号、矩阵雨、霓虹青光 | 米白纸张、酸性荧光绿、巨型排版、生物识别徽章 |
| `index1.php` | `index2.php` |

### 桌面预览

**GHOSTNET // BLACKSITE**

![GHOSTNET 登录界面](previews/ghostnet-desktop.png)

**HELIX // IDENTITY PROTOCOL**

![HELIX 登录界面](previews/helix-desktop.png)

---

## 快速开始

需要 **PHP 8.1+**（开发时使用 PHP 8.4 验证）。在项目目录中执行：

```bash
php -S 127.0.0.1:8000
```

然后访问：

- http://127.0.0.1:8000/index1.php
- http://127.0.0.1:8000/index2.php

Windows 下也可以双击 `start-server.bat`，前提是 `php` 已加入系统 `PATH`。注意：不能直接双击 `.php` 文件用浏览器打开，必须通过 PHP 服务器访问。

### 测试账号

| 页面 | 用户名 | 密码 |
| --- | --- | --- |
| `index1.php` — GHOSTNET | `ghost` | `neonrider2077` |
| `index2.php` — HELIX | `helix` | `acidvault02` |

账号密码按要求以常量形式硬编码在各自的 PHP 文件中，文件顶部注释也标注了测试凭据。

---

## 已实现

- 两套完全独立的视觉系统与响应式排版，支持手机、平板和桌面。
- 服务端 `POST` 验证、`hash_equals()` 定时安全比较、Session 登录态。
- CSRF Token 校验，登录成功后调用 `session_regenerate_id(true)`。
- 连续 5 次失败后锁定 30 秒，并显示实时倒计时；服务端会拒绝锁定期间的登录请求。
- 登录成功页展示本次 Session 的档案信息，并支持安全退出。
- 密码显隐、Caps Lock 提示、错误抖动、锁定/禁用态。
- 纯 CSS 动画 + Vanilla JS：矩阵数字雨、扫描线、信号波形、旋转生物识别徽章、滚动字条等。
- 支持 `prefers-reduced-motion`，为键盘用户提供可见焦点与跳过链接。
- 字体已本地化到 `assets/fonts/`，离线打开也不依赖 Google Fonts。
- 两个页面顶部可互相切换风格。

### 目录结构

```
.
├─ index1.php              # GHOSTNET 赛博终端登录
├─ index2.php              # HELIX 酸性粗野主义登录
├─ start-server.bat        # Windows 快速启动（需 PHP 在 PATH）
├─ README.md
├─ assets/
│  └─ fonts/               # 本地 WOFF2 字体
└─ previews/               # 桌面 / 手机 / 成功态截图
```

## 修改账号密码

打开对应的 PHP 文件，修改顶部常量即可：

```php
// index1.php
const P1_USER = 'ghost';
const P1_PASS = 'neonrider2077';

// index2.php
const P2_USER = 'helix';
const P2_PASS = 'acidvault02';
```

## 安全说明

这是一个**登录界面演示项目**，为了满足“用户名密码写死到 PHP 文件”的要求，凭据以明文常量保存。请不要将这套验证方式直接用于生产环境；生产系统应使用数据库、`password_hash()` / `password_verify()`、HTTPS、HttpOnly/Secure Cookie、限流与审计日志等完整方案。

## 设计参考

视觉方向受到了以下案例的启发，界面结构与代码均为本项目独立实现：

- [Cyberpunk Animated Login Terminal — Aura](https://www.aura.build/component/49A85)
- [Acid Kinetic Monolith — VibeUI](https://www.vibeui.studio/t/cmjm6z1b10005fibzp5io0rxq)
