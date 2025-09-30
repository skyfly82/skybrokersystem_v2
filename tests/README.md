# Comprehensive Courier Service Test Suite

This test suite provides comprehensive coverage for the new courier architecture in Symfony 7.x, with special focus on InPost integration. The tests are designed to achieve >90% meaningful code coverage while following modern testing patterns.

## Test Structure

### 1. Unit Tests (`tests/Unit/`)
- **Purpose**: Test individual components in isolation
- **Coverage**: All CourierIntegrationInterface implementations
- **Location**: `tests/Unit/Domain/Courier/`
- **Key Files**:
  - `InPostServiceTest.php` - Core service logic testing
  - `InPostAuthenticationServiceTest.php` - Authentication and security
  - `InPostApiClientTest.php` - HTTP client interactions

### 2. Integration Tests (`tests/Integration/`)
- **Purpose**: Test component interactions with mocked HTTP clients
- **Coverage**: HTTP calls, MockHttpClient usage, request/response handling
- **Location**: `tests/Integration/Domain/Courier/`
- **Key Files**:
  - `InPostServiceIntegrationTest.php` - Complete HTTP workflow testing

### 3. Functional Tests (`tests/Functional/`)
- **Purpose**: End-to-end business workflows
- **Coverage**: Complete shipment lifecycle, multi-step operations
- **Location**: `tests/Functional/Domain/Courier/`
- **Key Files**:
  - `CourierWorkflowTest.php` - Full business workflow testing

### 4. Performance Tests (`tests/Performance/`)
- **Purpose**: API response time validation and performance benchmarks
- **Coverage**: Response time thresholds, memory usage, concurrent operations
- **Location**: `tests/Performance/Domain/Courier/`
- **Key Files**:
  - `InPostServicePerformanceTest.php` - Performance benchmark testing

### 5. Security Tests (`tests/Security/`)
- **Purpose**: Authentication, authorization, and security validation
- **Coverage**: API key validation, input sanitization, injection prevention
- **Location**: `tests/Security/Domain/Courier/`
- **Key Files**:
  - `InPostSecurityTest.php` - Comprehensive security testing

### 6. Comprehensive Tests (`tests/Comprehensive/`)
- **Purpose**: Demonstrate complete testing architecture integration
- **Coverage**: All testing components working together
- **Location**: `tests/Comprehensive/Domain/Courier/`
- **Key Files**:
  - `InPostServiceComprehensiveTest.php` - Full integration demonstration

## Test Utilities and Support

### Test Fixtures (`tests/Fixtures/`)
Provides reusable test data for consistent testing:
- **InPostTestFixtures.php** - Complete test data for all scenarios
- Valid/invalid shipment requests
- API response templates
- Error responses
- Webhook payloads
- Performance test data
- Security test payloads

### Custom Assertions (`tests/Utils/CourierTestAssertions.php`)
Domain-specific assertions for better test readability:
- `assertValidShipmentRequest()` - Validates shipment request data
- `assertValidTrackingDetails()` - Validates tracking response structure
- `assertValidPolishPostalCode()` - Validates Polish postal code format
- `assertValidPaczkomatCode()` - Validates Paczkomat code format
- `assertExecutionTimeWithin()` - Performance assertions
- `assertInputSanitized()` - Security validation assertions
- And many more...

### Test Helper (`tests/Utils/CourierTestHelper.php`)
Utility methods for test setup and execution:
- Service factory methods with mocked dependencies
- HTTP client mocking utilities
- Performance measurement tools
- Test data generation
- Mock response builders

## Running Tests

### All Tests
```bash
# Run complete test suite
./vendor/bin/phpunit

# Run with coverage
./vendor/bin/phpunit --coverage-html coverage/
```

### By Test Type
```bash
# Unit tests only
./vendor/bin/phpunit --testsuite=Unit

# Integration tests only
./vendor/bin/phpunit --testsuite=Integration

# Functional tests only
./vendor/bin/phpunit --testsuite=Functional

# Performance tests only
./vendor/bin/phpunit tests/Performance/

# Security tests only
./vendor/bin/phpunit tests/Security/

# Comprehensive tests only
./vendor/bin/phpunit tests/Comprehensive/
```

### Specific Test Areas
```bash
# All InPost tests
./vendor/bin/phpunit tests/ --filter=InPost

# Courier-specific tests
./vendor/bin/phpunit tests/Unit/Domain/Courier/

# Authentication tests
./vendor/bin/phpunit tests/ --filter=Authentication

# Security tests
./vendor/bin/phpunit tests/ --filter=Security
```

### With Specific Options
```bash
# Verbose output
./vendor/bin/phpunit --verbose

# Stop on failure
./vendor/bin/phpunit --stop-on-failure

# Run specific test method
./vendor/bin/phpunit --filter=testCreateShipmentSuccess

# Generate coverage
./vendor/bin/phpunit --coverage-text --coverage-html=coverage/
```

## Key Testing Features

### 1. Meaningful Test Coverage
- Tests validate actual business logic, not just code coverage
- Each test verifies specific functionality and edge cases
- Comprehensive error scenario testing
- Real-world data validation

### 2. Modern Testing Patterns
- **Data Providers**: Reusable test data sets
- **Custom Assertions**: Domain-specific validation methods
- **Test Doubles**: Proper mocks and stubs usage
- **Test Fixtures**: Consistent test data across tests
- **Builder Pattern**: Flexible test data creation

### 3. Performance Validation
- API response time thresholds (< 2s for shipment creation)
- Memory usage monitoring
- Concurrent operation testing
- Bulk operation performance validation

### 4. Security Testing
- Input validation and sanitization
- API key format validation
- Injection attack prevention
- Authentication flow security
- Webhook signature verification

### 5. Error Handling
- All error scenarios covered
- Proper exception testing
- Retry mechanism validation
- Rate limiting handling
- Network timeout scenarios

## Test Data Management

### Using Test Fixtures
```php
// Use predefined test data
$request = InPostTestFixtures::createValidInPostShipmentRequest();
$response = InPostTestFixtures::successfulShipmentCreationResponse();

// Generate random test data
$trackingNumber = InPostTestFixtures::randomTrackingNumber();
$postalCode = InPostTestFixtures::randomPolishPostalCode();
```

### Using Data Providers
```php
/**
 * @dataProvider parcelSizeProvider
 */
public function testParcelValidation($size, $dimensions, $expected)
{
    // Test implementation
}

public static function parcelSizeProvider(): array
{
    return InPostTestFixtures::parcelSizeTestData();
}
```

### Using Custom Assertions
```php
// Instead of multiple basic assertions
$this->assertValidInPostShipmentRequest($request);

// Instead of manual validation
$this->assertValidPolishPostalCode($postalCode);
$this->assertValidPaczkomatCode($code);
```

## Performance Benchmarks

The test suite validates these performance requirements:

- **Shipment Creation**: < 2 seconds
- **Tracking Queries**: < 1 second
- **Label Generation**: < 3 seconds
- **Bulk Operations**: < 1.5 seconds per shipment average
- **Memory Usage**: < 50MB for large operations
- **Paczkomat Search**: < 1.5 seconds

## Security Validation

The test suite validates these security aspects:

- API key format validation and injection prevention
- Input sanitization against XSS, SQL injection, command injection
- Header injection prevention
- Webhook signature verification
- SSL/TLS certificate validation
- Credential exposure prevention in logs and errors
- Rate limiting compliance

## Integration with CI/CD

The test suite is designed to work seamlessly with continuous integration:

- Environment-aware test execution
- Performance regression detection
- Security vulnerability prevention
- Comprehensive coverage reporting
- Failure isolation and reporting

## Best Practices Demonstrated

1. **Test Organization**: Clear separation by test type and purpose
2. **Data Management**: Consistent test data using fixtures
3. **Assertion Quality**: Domain-specific, meaningful assertions
4. **Error Testing**: Comprehensive error scenario coverage
5. **Performance Focus**: Built-in performance validation
6. **Security First**: Security testing integrated throughout
7. **Maintainability**: Reusable utilities and helpers
8. **Documentation**: Self-documenting test names and structure

## Coverage Goals

This test suite is designed to achieve:
- **>90% Line Coverage**: All critical code paths tested
- **>95% Branch Coverage**: All conditional logic validated
- **100% Interface Coverage**: All public methods tested
- **Complete Error Coverage**: All error scenarios handled
- **Performance Coverage**: All critical operations benchmarked
- **Security Coverage**: All security aspects validated

The focus is on meaningful coverage that validates actual business functionality, not just achieving high coverage percentages.