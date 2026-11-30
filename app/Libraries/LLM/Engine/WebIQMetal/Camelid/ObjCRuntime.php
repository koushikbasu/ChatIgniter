<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

use FFI;
use RuntimeException;

final class ObjCRuntime
{
    private const UTF8 = 0x08000100;

    private FFI $objc;
    private FFI $coreFoundation;

    /** @var array<string, FFI\CData> */
    private array $functions = [];

    public function __construct()
    {
        if (!extension_loaded('FFI')) {
            throw new RuntimeException('The PHP FFI extension is required.');
        }

        $this->objc = FFI::cdef(
            <<<'C'
            typedef void *id;
            typedef void *SEL;
            typedef void *Class;
            typedef void *Method;
            typedef void *IMP;
            typedef unsigned long NSUInteger;
            typedef unsigned long uintptr_t;
            typedef unsigned int uint32_t;

            typedef struct {
                NSUInteger width;
                NSUInteger height;
                NSUInteger depth;
            } MTLSize;

            typedef id (*fn_id_0)(id, SEL);
            typedef id (*fn_id_id)(id, SEL, id);
            typedef id (*fn_id_id_ptr)(id, SEL, id, id *);
            typedef id (*fn_id_id_id_ptr)(id, SEL, id, id, id *);
            typedef id (*fn_id_u64_u64)(id, SEL, NSUInteger, NSUInteger);
            typedef void *(*fn_ptr_0)(id, SEL);
            typedef void (*fn_void_0)(id, SEL);
            typedef void (*fn_void_id)(id, SEL, id);
            typedef void (*fn_void_id_u64_u64)(id, SEL, id, NSUInteger, NSUInteger);
            typedef void (*fn_void_ptr_u64_u64)(id, SEL, const void *, NSUInteger, NSUInteger);
            typedef void (*fn_void_size_size)(id, SEL, MTLSize, MTLSize);

            Class objc_getClass(const char *name);
            Class object_getClass(id object);
            SEL sel_registerName(const char *name);
            Method class_getInstanceMethod(Class cls, SEL name);
            IMP method_getImplementation(Method method);
            C,
            '/usr/lib/libobjc.A.dylib',
        );

        $this->coreFoundation = FFI::cdef(
            <<<'C'
            typedef const void *CFAllocatorRef;
            typedef const void *CFStringRef;
            CFStringRef CFStringCreateWithCString(
                CFAllocatorRef alloc,
                const char *cStr,
                unsigned int encoding
            );
            void CFRelease(const void *cf);
            C,
            '/System/Library/Frameworks/CoreFoundation.framework/CoreFoundation',
        );
    }

    public function autoreleasePool(): FFI\CData
    {
        $poolClass = $this->objc->objc_getClass('NSAutoreleasePool');
        return $this->id0($this->id0($poolClass, 'alloc'), 'init');
    }

    public function drain(FFI\CData $pool): void
    {
        $this->void0($pool, 'drain');
    }

    public function string(string $value): FFI\CData
    {
        $string = $this->coreFoundation->CFStringCreateWithCString(
            null,
            $value,
            self::UTF8,
        );
        if ($string === null || FFI::isNull($string)) {
            throw new RuntimeException('Could not create a Core Foundation string.');
        }

        return $this->objc->cast('id', $string);
    }

    public function releaseString(FFI\CData $string): void
    {
        $this->coreFoundation->CFRelease($string);
    }

    public function phpString(FFI\CData $string): string
    {
        $pointer = $this->ptr0($string, 'UTF8String');
        if ($pointer === null || FFI::isNull($pointer)) {
            return '';
        }

        return FFI::string($this->objc->cast('char *', $pointer));
    }

    public function id0(FFI\CData $receiver, string $selector): FFI\CData
    {
        return ($this->function($receiver, $selector, 'fn_id_0'))(
            $receiver,
            $this->selector($selector),
        );
    }

    public function idId(
        FFI\CData $receiver,
        string $selector,
        FFI\CData $argument,
    ): FFI\CData {
        return ($this->function($receiver, $selector, 'fn_id_id'))(
            $receiver,
            $this->selector($selector),
            $argument,
        );
    }

    public function idIdPtr(
        FFI\CData $receiver,
        string $selector,
        FFI\CData $first,
        FFI\CData $second,
    ): FFI\CData {
        return ($this->function($receiver, $selector, 'fn_id_id_ptr'))(
            $receiver,
            $this->selector($selector),
            $first,
            $second,
        );
    }

    public function idIdIdPtr(
        FFI\CData $receiver,
        string $selector,
        FFI\CData $first,
        ?FFI\CData $second,
        FFI\CData $third,
    ): FFI\CData {
        return ($this->function($receiver, $selector, 'fn_id_id_id_ptr'))(
            $receiver,
            $this->selector($selector),
            $first,
            $second,
            $third,
        );
    }

    public function idU64U64(
        FFI\CData $receiver,
        string $selector,
        int $first,
        int $second,
    ): FFI\CData {
        return ($this->function($receiver, $selector, 'fn_id_u64_u64'))(
            $receiver,
            $this->selector($selector),
            $first,
            $second,
        );
    }

    public function ptr0(FFI\CData $receiver, string $selector): FFI\CData
    {
        return ($this->function($receiver, $selector, 'fn_ptr_0'))(
            $receiver,
            $this->selector($selector),
        );
    }

    public function void0(FFI\CData $receiver, string $selector): void
    {
        ($this->function($receiver, $selector, 'fn_void_0'))(
            $receiver,
            $this->selector($selector),
        );
    }

    public function voidId(
        FFI\CData $receiver,
        string $selector,
        FFI\CData $argument,
    ): void {
        ($this->function($receiver, $selector, 'fn_void_id'))(
            $receiver,
            $this->selector($selector),
            $argument,
        );
    }

    public function voidIdU64U64(
        FFI\CData $receiver,
        string $selector,
        FFI\CData $object,
        int $first,
        int $second,
    ): void {
        ($this->function($receiver, $selector, 'fn_void_id_u64_u64'))(
            $receiver,
            $this->selector($selector),
            $object,
            $first,
            $second,
        );
    }

    /** @param list<int> $values */
    public function voidUInt32s(
        FFI\CData $receiver,
        string $selector,
        array $values,
        int $index,
    ): void {
        $count = count($values);
        $parameters = $this->objc->new("uint32_t[{$count}]");
        foreach ($values as $offset => $value) {
            $parameters[$offset] = $value;
        }

        ($this->function($receiver, $selector, 'fn_void_ptr_u64_u64'))(
            $receiver,
            $this->selector($selector),
            $parameters,
            $count * 4,
            $index,
        );
    }

    public function dispatch(
        FFI\CData $receiver,
        int $gridWidth,
        int $groupWidth,
    ): void {
        $grid = $this->objc->new('MTLSize');
        $grid->width = $gridWidth;
        $grid->height = 1;
        $grid->depth = 1;

        $group = $this->objc->new('MTLSize');
        $group->width = $groupWidth;
        $group->height = 1;
        $group->depth = 1;

        $selector = 'dispatchThreads:threadsPerThreadgroup:';
        ($this->function($receiver, $selector, 'fn_void_size_size'))(
            $receiver,
            $this->selector($selector),
            $grid,
            $group,
        );
    }

    public function objectPointer(): FFI\CData
    {
        return $this->objc->new('id[1]');
    }

    private function selector(string $name): FFI\CData
    {
        return $this->objc->sel_registerName($name);
    }

    private function function(
        FFI\CData $receiver,
        string $selector,
        string $type,
    ): FFI\CData {
        $class = $this->objc->object_getClass($receiver);
        $address = $this->objc->cast('uintptr_t', $class)->cdata;
        $key = "{$address}:{$selector}:{$type}";
        if (isset($this->functions[$key])) {
            return $this->functions[$key];
        }

        $method = $this->objc->class_getInstanceMethod(
            $class,
            $this->selector($selector),
        );
        if ($method === null || FFI::isNull($method)) {
            throw new RuntimeException("Objective-C selector not found: {$selector}");
        }

        return $this->functions[$key] = $this->objc->cast(
            $type,
            $this->objc->method_getImplementation($method),
        );
    }
}
