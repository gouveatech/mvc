<header class="site-header">
    <a class="brand" href="/">GouveaTech <span>MVC</span></a>
    <nav aria-label="Main navigation">
        <a href="/"<?= $context->get('active') === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
        <a href="/about"<?= $context->get('active') === 'about' ? ' aria-current="page"' : '' ?>>About</a>
        <a href="/products"<?= $context->get('active') === 'products' ? ' aria-current="page"' : '' ?>>Products</a>
        <a href="/contact"<?= $context->get('active') === 'contact' ? ' aria-current="page"' : '' ?>>Contact</a>
    </nav>
</header>
