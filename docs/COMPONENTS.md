# Presentation components

Components are explicitly registered application-owned instances that return markup. They are a small rendering extension point, not a design system or third-party plugin mechanism.

```php
final class BadgeComponent implements ComponentInterface
{
    public function render(RenderContext $context, array $properties, array $slots = []): string
    {
        $label = $properties['label'] ?? '';
        if (!is_string($label)) {
            throw new InvalidArgumentException('The label must be a string.');
        }

        return '<span class="badge">' . $context->text($label) . '</span>';
    }
}
```

Register the instance by a logical component name:

```php
$configuration = new MvcConfiguration(
    viewDirectories: [$viewDirectory],
    components: ['badge' => new BadgeComponent()],
);
```

Templates render it with `$context->component('badge', ['label' => $label])`. Component properties are ordinary data; components must escape them for each output context. A component receives the same `RenderContext` as its calling template and can read all data available through `$context->data()` and `$context->get()`. Properties and slots do not restrict that access and are not a security boundary. Optional slots are an explicit `array<string, string>` of **trusted application-generated markup**. Slots are not escaped or sanitized by MVC. Never place raw request input in a slot.

Partials receive only the data explicitly passed to `partial()` and do not inherit parent data. Components intentionally receive the caller's full render context. The component registry is fixed by application configuration. Request values cannot select a component class. Component-to-component cycles and excessive nesting are rejected. Component instances belong to the application and should not hold per-request mutable render state.
