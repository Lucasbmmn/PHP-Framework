# Request Hydration & Validation

The framework provides an attribute-based, type-safe request hydration and validation system. It automatically maps incoming HTTP request data (query parameters and JSON body) into Data Transfer Objects (DTOs) and validates property constraints before passing them to your business logic.

---

## Validation Flow

```mermaid
flowchart LR
    Request[PSR-7 ServerRequest] --> Hydrator[RequestHydrator]
    Hydrator --> DTO[Instantiate DTO with Data]
    DTO --> Validator[Validator]
    Validator --> Check{Violations Found?}
    Check -->|Yes| Throw[Throw ValidationException HTTP 422]
    Check -->|No| Success[Return Validated DTO to Controller]
```

---

## Creating a Request DTO

DTOs are defined as standard PHP classes with constructor property promotion and constraint attributes:

```php
namespace App\Dto;

use Lucasbmmn\Framework\Validation\Attribute\Email;
use Lucasbmmn\Framework\Validation\Attribute\Length;
use Lucasbmmn\Framework\Validation\Attribute\NotBlank;
use Lucasbmmn\Framework\Validation\Attribute\NotNull;

final readonly class CreateUserRequestDto
{
    public function __construct(
        #[NotBlank(message: 'First name is required.')]
        #[Length(min: 2, max: 50)]
        public string $firstName,

        #[NotBlank(message: 'Last name is required.')]
        #[Length(min: 2, max: 50)]
        public string $lastName,

        #[NotNull]
        #[Email(message: 'Please provide a valid email address.')]
        public string $email,

        #[NotBlank]
        #[Length(min: 8, message: 'Password must be at least 8 characters long.')]
        public string $password,
    ) {}
}
```

---

## Validating Requests in Controllers

Use `$this->validateRequest($request, DtoClass::class)` inside any controller extending [`BaseController`](../src/Presentation/Controller/BaseController.php):

```php
namespace App\Controller;

use App\Dto\CreateUserRequestDto;
use Lucasbmmn\Framework\Presentation\Controller\BaseController;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Post;
use Lucasbmmn\Framework\Presentation\Routing\Attribute\Route;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

#[Route('/api/users')]
final readonly class UserController extends BaseController
{
    #[Post('')]
    public function create(ServerRequestInterface $request): ResponseInterface
    {
        // Hydrates body & query parameters and validates constraints
        /** @var CreateUserRequestDto $dto */
        $dto = $this->validateRequest($request, CreateUserRequestDto::class);

        // If invalid, a ValidationException (HTTP 422) is thrown automatically
        $user = $this->userService->create($dto);

        return $this->created($user);
    }
}
```

---

## Available Constraint Attributes

All constraints are located under `Lucasbmmn\Framework\Validation\Attribute`:

| Attribute     | Parameters              | Placeholders                                                    | Example                                         | Description                                                     |
|---------------|-------------------------|-----------------------------------------------------------------|-------------------------------------------------|-----------------------------------------------------------------|
| `#[NotNull]`  | `message`               | `{property}`                                                    | `#[NotNull]`                                    | Ensures the value is not `null`.                                |
| `#[NotBlank]` | `message`               | `{property}`                                                    | `#[NotBlank]`                                   | Ensures a string is not empty or composed solely of whitespace. |
| `#[Email]`    | `message`               | `{property}`, `{value}`                                         | `#[Email]`                                      | Validates email address format via `filter_var`.                |
| `#[Length]`   | `min`, `max`, `message` | `{property}`, `{min}`, `{max}`, `{limit}`, `{length}`, `{unit}` | `#[Length(min: 3, max: 20)]`                    | Validates string length or array count.                         |
| `#[Min]`      | `value`, `message`      | `{property}`, `{value}`, `{min}`, `{limit}`                     | `#[Min(18, message: 'Must be at least {min}')]` | Ensures numeric value is `>= min`.                              |
| `#[Max]`      | `value`, `message`      | `{property}`, `{value}`, `{max}`, `{limit}`                     | `#[Max(100)]`                                   | Ensures numeric value is `<= max`.                              |
| `#[Pattern]`  | `pattern`, `message`    | `{property}`, `{pattern}`, `{value}`                            | `#[Pattern('/^[A-Z]{3}-\d{4}$/')]`              | Validates value against a regular expression.                   |

---

## Named Placeholders in Validation Messages

All validation attributes support dynamic interpolation of named `{placeholder}` tokens in custom `message` strings. Tokens are replaced at validation time using `strtr`:

### Common Placeholders

* **`{property}`**: Available on all constraint attributes. Evaluates to the target property's name.
* **`{value}`**: Available on `#[Email]`, `#[Pattern]`, `#[Min]`, and `#[Max]`. Evaluates to the input value that triggered the violation.

### Constraint-Specific Placeholders

| Constraint       | Placeholders                    | Description                                                                               |
|------------------|---------------------------------|-------------------------------------------------------------------------------------------|
| **`#[Length]`**  | `{min}`                         | Configured minimum boundary value.                                                        |
|                  | `{max}`                         | Configured maximum boundary value.                                                        |
|                  | `{limit}`                       | Boundary limit that was violated (`min` or `max`).                                        |
|                  | `{length}`                      | Actual string character count or array element count.                                     |
|                  | `{unit}`                        | Automatically set to `'characters'` for strings, or `'items'` for arrays and `Countable`. |
| **`#[Min]`**     | `{min}` / `{limit}` / `{value}` | Minimum allowed numeric threshold (`$value`).                                             |
| **`#[Max]`**     | `{max}` / `{limit}` / `{value}` | Maximum allowed numeric threshold (`$value`).                                             |
| **`#[Pattern]`** | `{pattern}`                     | Configured regular expression pattern.                                                    |
|                  | `{value}`                       | The rejected string value.                                                                |
| **`#[Email]`**   | `{value}`                       | The rejected email string.                                                                |

### Placeholder Usage Example

```php
namespace App\Dto;

use Lucasbmmn\Framework\Validation\Attribute\Email;
use Lucasbmmn\Framework\Validation\Attribute\Length;
use Lucasbmmn\Framework\Validation\Attribute\Max;
use Lucasbmmn\Framework\Validation\Attribute\Min;
use Lucasbmmn\Framework\Validation\Attribute\NotBlank;
use Lucasbmmn\Framework\Validation\Attribute\Pattern;

final readonly class UserRegistrationDto
{
    public function __construct(
        #[NotBlank(message: 'The {property} field cannot be left blank.')]
        #[Length(
            min: 3,
            max: 20,
            message: '{property} must be between {min} and {max} {unit} (current: {length}).'
        )]
        public string $username,

        #[Email(message: '"{value}" is not an acceptable email address for {property}.')]
        public string $email,

        #[Min(18, message: '{property} must be at least {min} years old.')]
        #[Max(120, message: '{property} cannot exceed {max}.')]
        public int $age,

        #[Pattern('/^[A-Z0-9_-]+$/i', message: 'Field {property} "{value}" does not conform to {pattern}.')]
        public string $referralCode,
    ) {}
}
```

---

## Array Query Parameter Conventions

The framework's `QueryParameterParserMiddleware` automatically normalizes incoming query parameters according to modern REST/HTTP conventions before reaching controllers and DTO hydration:

| Convention              | Query String Example             | Parsed Result                          |
|-------------------------|----------------------------------|----------------------------------------|
| **Repeated Keys**       | `?tags=php&tags=docker&tags=tdd` | `['tags' => ['php', 'docker', 'tdd']]` |
| **Bracket Notation**    | `?tags[]=php&tags[]=docker`      | `['tags' => ['php', 'docker']]`        |
| **JSON Array Notation** | `?tags=["php","docker"]`         | `['tags' => ['php', 'docker']]`        |

Strings containing commas (e.g. `?search=hello, world`) remain completely untouched as strings to avoid ambiguity.

When binding to a DTO with constructor property promotion (e.g. `public array $tags`), `RequestHydrator` directly passes the pre-normalized array from `$request->getQueryParams()`.

---

## Custom DTO Deserialization (`fromArray`)

If your DTO requires custom type transformations (such as converting ISO 8601 strings into `DateTimeImmutable`), define a static `fromArray` method. `RequestHydrator` will automatically invoke it:

```php
namespace App\Dto;

use DateTimeImmutable;
use Lucasbmmn\Framework\Validation\Attribute\NotNull;

final readonly class AppointmentRequestDto
{
    public function __construct(
        #[NotNull]
        public string $title,

        #[NotNull]
        public DateTimeImmutable $scheduledAt,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: (string) ($data['title'] ?? ''),
            scheduledAt: new DateTimeImmutable($data['scheduled_at'] ?? 'now')
        );
    }
}
```

---

## Creating Custom Constraints

Custom validation constraints implement `Lucasbmmn\Framework\Validation\Attribute\ConstraintInterface`:

### Example: Strong Password Validator

```php
namespace App\Validation\Attribute;

use Attribute;
use Lucasbmmn\Framework\Validation\Attribute\ConstraintInterface;
use Override;

#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class StrongPassword implements ConstraintInterface
{
    public function __construct(
        private string $message = 'Password must include uppercase, lowercase, number, and special character.'
    ) {}

    #[Override]
    public function validate(mixed $value, string $property): ?string
    {
        if ($value === null || $value === '') {
            return null; // Let #[NotBlank] or #[NotNull] handle empty values
        }

        $isStrong = preg_match('/[A-Z]/', $value)
            && preg_match('/[a-z]/', $value)
            && preg_match('/[0-9]/', $value)
            && preg_match('/[^A-Za-z0-9]/', $value);

        return $isStrong ? null : $this->message;
    }
}
```

---

## Validation Error Response Format

When validation fails, `ValidationException` produces an HTTP `422 Unprocessable Content` response:

```json
{
  "status": 422,
  "error": "Unprocessable Content",
  "timestamp": "2026-08-23T21:34:18+00:00",
  "code": "VALIDATION_FAILED",
  "message": "Validation failed for request data",
  "violations": {
    "email": [
      "Please provide a valid email address."
    ],
    "password": [
      "Password must be at least 8 characters long."
    ]
  }
}
```
