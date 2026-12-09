# 青屿 QINGYU · 轻量内容 CMS

一个绿色 / 蓝色系、充满生长感的原创内容站。前台与后台全部使用 PHP + HTML 混写，没有前端构建步骤，也不需要额外依赖。

- 前台首页：`http://localhost/qingyu/`
- 后台入口：`http://localhost/qingyu/admin.php`
- 默认账号：`admin`
- 默认密码：`admin888`

> 第一次登录后，建议在后台「站点设置 → 账号安全」中修改密码。

---

## 运行方式

### 推荐：通过 phpStudy 的 Web 服务访问

1. 打开 phpStudy，启动 **MySQL**（`127.0.0.1:3306`，用户名 / 密码：`root` / `root`）。
2. 启动 Apache 或 Nginx，确保网站根目录为 `D:\phpstudy_pro\WWW`。
3. 浏览器访问 `http://127.0.0.1/qingyu/`。
4. 后台访问 `http://127.0.0.1/qingyu/admin.php`。

项目第一次打开时会**自动创建数据库和数据表**，并写入 5 个栏目、12 篇演示文章和管理员账号，无需手动导入 SQL。

数据库信息：

```text
主机：127.0.0.1
端口：3306
用户：root
密码：root
数据库：qingyu_cms
数据表前缀：qy_
```

如果希望恢复演示数据：在 MySQL 中删除 `qingyu_cms` 数据库，再刷新前台即可重新自动安装。

### 也可以使用 PHP 内置预览服务器

```bat
cd /d D:\phpstudy_pro\WWW
D:\phpstudy_pro\Extensions\php\php7.3.4nts\php.exe -S 127.0.0.1:8080 -t .
```

然后访问 `http://127.0.0.1:8080/qingyu/`。

> 需要 PHP 已启用 `pdo_mysql` 与 `mbstring` 扩展。phpStudy 自带的 PHP 7.3 / PHP 8.2 配置通常已启用。

---

## 已实现的功能

### 前台

- 杂志感首页：动效首屏、精选文章、栏目入口、最新文章、热门阅读榜。
- 栏目浏览：由后台动态配置的栏目导航、栏目介绍与文章列表。
- 全文搜索：标题、摘要、正文联合搜索。
- 全部故事归档：分页浏览。
- 文章详情页：阅读进度、文章目录、作者信息、相关推荐、上一篇 / 下一篇。
- 自动计算阅读时长、阅读量统计、分享 / 复制链接。
- 响应式设计：桌面、平板、手机均可阅读。
- 基础 SEO：标题、描述、Canonical、Open Graph。

### 后台

- 登录鉴权、CSRF 防护、密码哈希存储、登录失败限流。
- 概览仪表盘：文章数量、发布状态、阅读量、近 7 天发布图表、栏目占比。
- 文章管理：新增、编辑、删除，草稿 / 发布 / 定时发布，首页推荐，自定义作者、发布时间。
- 封面管理：上传 JPG / PNG / WebP 或从预设封面中挑选。
- 富内容输入：支持直接写纯文本（空行分段），也支持 HTML；带编辑工具栏与实时预览。
- 栏目管理：新增、编辑、排序、颜色设置、删除保护（栏目下有文章时不可删除）。
- 站点设置：站点名称、标语、介绍、SEO 描述、页脚信息。
- 账号安全：修改后台密码。

---

## 目录结构

```text
qingyu/
├── index.php                 # 首页 / 栏目 / 搜索 / 全部故事
├── article.php               # 文章详情
├── admin.php                 # 后台入口与全部后台写操作
├── README.md
├── inc/
│   ├── bootstrap.php         # 数据库、自动安装、公共函数、鉴权、安全
│   ├── seed.php              # 首次安装的栏目与文章内容
│   ├── header.php            # 前台公共页头
│   ├── footer.php            # 前台公共页脚
│   ├── article-card.php      # 文章卡片组件
│   └── admin/
│       ├── login.php
│       ├── dashboard.php
│       ├── articles.php
│       ├── article-edit.php
│       ├── categories.php
│       └── settings.php
└── assets/
    ├── css/
    │   ├── style.css         # 前台样式
    │   └── admin.css         # 后台与登录页样式
    ├── js/
    │   ├── main.js           # 前台交互
    │   └── admin.js          # 后台交互
    ├── img/                  # 演示封面与站点图标
    └── uploads/              # 后台上传的封面（含禁止脚本执行的 .htaccess）
```

---

## 设计说明

- 主色：翡翠绿 `#12bd86`、湖水蓝 `#2f7df6`、青柠 `#d3f660`，搭配深墨绿 `#08251f`。
- 标题使用宋体 / Noto Serif SC，兼顾东方气质与现代杂志感。
- 动效包括滚动揭示、悬停位移、跑马灯、阅读进度和首屏视差；已适配 `prefers-reduced-motion`。
- 演示文章图片来自 Unsplash，并已下载到本地，不依赖外链图片服务。

## 兼容性

- PHP 7.3+（已在 PHP 7.3.4 与 PHP 8.2.9 下测试）
- MySQL 5.7+
- 现代 Chrome / Edge / Firefox / Safari

---

保持好奇，继续生长。
