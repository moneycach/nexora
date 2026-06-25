<?php

namespace Tests\Unit;

use Opis\Closure\SerializableClosure;
use Opis\Closure\SecurityException;
use PHPUnit\Framework\TestCase;

class SerializableClosureAuditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SerializableClosure::removeSecurityProvider();
    }

    /** @test */
    public function it_can_serialize_and_unserialize_a_simple_closure()
    {
        $closure = function ($a, $b) {
            return $a + $b;
        };

        $wrapper = new SerializableClosure($closure);
        $serialized = serialize($wrapper);
        $unserialized = unserialize($serialized);

        $this->assertInstanceOf(SerializableClosure::class, $unserialized);
        $this->assertEquals(3, $unserialized(1, 2));
    }

    /** @test */
    public function it_can_handle_use_variables()
    {
        $factor = 10;
        $closure = function ($a) use ($factor) {
            return $a * $factor;
        };

        $wrapper = new SerializableClosure($closure);
        $serialized = serialize($wrapper);
        $unserialized = unserialize($serialized);

        $this->assertEquals(50, $unserialized(5));
    }

    /** @test */
    public function it_can_use_security_provider()
    {
        SerializableClosure::setSecretKey('secret-key');

        $closure = function () {
            return 'secure';
        };

        $wrapper = new SerializableClosure($closure);
        $serialized = serialize($wrapper);
        
        // Ensure signature is present (starts with @hash.)
        // But since SerializableClosure implements Serializable, serialize() returns a string that contains the signature inside if using standard serialize,
        // Wait, SerializableClosure::serialize returns the string data. 
        // But serialize($wrapper) returns PHP serialized format string.
        // We can inspect the internal data by looking at what serialize returns? 
        // No, Serializable::serialize returns the string content.
        
        $unserialized = unserialize($serialized);
        $this->assertEquals('secure', $unserialized());
    }

    /** @test */
    public function it_throws_exception_if_signature_is_invalid()
    {
        SerializableClosure::setSecretKey('secret-key');

        $closure = function () {
            return 'secure';
        };

        $wrapper = new SerializableClosure($closure);
        $serialized = serialize($wrapper);

        // Tamper with the serialized string
        // The format is C:32:"Opis\Closure\SerializableClosure":...:{...}
        // We need to modify the inner content.
        
        // Simple tampering: replace 'secure' with 'hacked' if it appears in plain text
        // Or just change a byte in the hash
        
        // Since we don't know the exact format easily without parsing, let's just try to change the last character if it's part of the payload
        $tampered = str_replace('secure', 'hacked', $serialized);
        
        if ($tampered === $serialized) {
             // If replacement didn't happen, try changing a digit
             $tampered = substr($serialized, 0, -2) . 'X' . substr($serialized, -1);
        }

        $this->expectException(SecurityException::class);
        unserialize($tampered);
    }
    
    /** @test */
    public function it_handles_nested_closures()
    {
        $closure = function ($a) {
            return function ($b) use ($a) {
                return $a * $b;
            };
        };

        $wrapper = new SerializableClosure($closure);
        $serialized = serialize($wrapper);
        $unserialized = unserialize($serialized);
        
        $inner = $unserialized(5);
        $this->assertEquals(10, $inner(2));
    }
    
    /** @test */
    public function it_handles_recursive_closures()
    {
        $factorial = function ($n) use (&$factorial) {
            return $n <= 1 ? 1 : $n * $factorial($n - 1);
        };

        $wrapper = new SerializableClosure($factorial);
        $serialized = serialize($wrapper);
        $unserialized = unserialize($serialized);
        
        $this->assertEquals(120, $unserialized(5));
    }
    
    /** @test */
    public function it_handles_object_binding()
    {
        $obj = new \stdClass();
        $obj->value = 42;
        
        $closure = function () {
            return $this->value;
        };
        
        $closure = $closure->bindTo($obj);
        
        $wrapper = new SerializableClosure($closure);
        $serialized = serialize($wrapper);
        $unserialized = unserialize($serialized);
        
        $this->assertEquals(42, $unserialized());
    }
    
    /** @test */
    public function it_validates_unserialized_data_structure()
    {
        // Manually construct invalid serialized data
        // SerializableClosure expects specific format
        
        $wrapper = new SerializableClosure(function(){});
        // We mock the unserialize call by creating a partial mock or just passing bad data to unserialize()
        // But we can't easily call unserialize() on the object directly unless we use the interface method
        // But Serializable::unserialize is called by PHP's unserialize function.
        
        // Let's try to unserialize a string that claims to be SerializableClosure but has bad data
        // C:32:"Opis\Closure\SerializableClosure":6:{bad}
        
        $badData = 'C:32:"Opis\Closure\SerializableClosure":10:{bad-format}';
        
        // This might throw a Notice or Error from unserialize() itself before reaching our code if format is really bad
        // But if we pass valid "outer" serialization but invalid "inner" data:
        
        $innerData = serialize('not-an-array');
        $serialized = 'C:32:"Opis\Closure\SerializableClosure":'.strlen($innerData).':{'.$innerData.'}';
        
        $this->expectException(SecurityException::class);
        $this->expectExceptionMessage("Invalid serialization data");
        
        unserialize($serialized);
    }
}
