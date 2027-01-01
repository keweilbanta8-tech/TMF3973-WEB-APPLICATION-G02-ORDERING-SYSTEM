# Staff 导航修改记录

在以下三个页面的顶部导航加入 `Menu & Promotions` 入口，链接到 `staff-menu-promotion.html`（UI-09）：

- `staff/order-management.php`：订单管理。
- `staff/staff-loyalty.html`：会员积分和奖励管理。
- `staff/staff-menu-promotion.html`：菜单和促销管理。

使用普通 HTML 链接，沿用原来的导航样式。

后续按要求，把三个页面的 `Customer Records` 和 `Rewards Management` 合并成一个 `Customer Record & Rewards Management` 入口，直接打开 `staff-loyalty.html`。页面内的顾客资料和奖励管理区域保留。

三个页面均新增 `Logout` 按钮：

- `staff/css/staff-navigation.css`：只设置 Logout 按钮样式。
- `staff/js/staff-navigation.js`：点击时获取现有 Staff 验证令牌，再通过表单提交到 `auth/logout.php`。
- `auth/logout.php`：保留原来的顾客退出流程，并允许管理员使用 Staff 令牌退出。退出会清除登录 Session 和 Cookie，然后返回登录页。

没有修改数据库或订单、会员、菜单、奖励的业务处理。截图里的顾客资料加载错误未在这次导航修改中处理。
