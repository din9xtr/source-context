<?php

declare(strict_types=1);

namespace Din9xtr\SourceContext\Proxy;

use ReflectionClass;
use ReflectionIntersectionType;
use ReflectionMethod;
use Din9xtr\SourceContext\Contract\SourceContextInterface;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

final class ProxyGenerator
{
    public static function createProxy(object $realInstance, SourceContextInterface $context): object
    {
        $reflection = new ReflectionClass($realInstance);
        $className = 'Proxy_' . $reflection->getShortName() . '_' . uniqid('', false);

        $interfaces = $reflection->getInterfaceNames();
        $interfacesCode = $interfaces ? 'implements ' . implode(', ', $interfaces) : '';

        $methodsCode = '';
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isConstructor() || $method->isStatic()) {
                continue;
            }

            $methodName = $method->getName();
            $parameters = self::generateParameters($method);

            $returnType = $method->hasReturnType() ? ': ' . self::typeToString($method->getReturnType()) : '';
            $returnTypeObj = $method->getReturnType();
            $isVoid = $returnTypeObj instanceof ReflectionNamedType && $returnTypeObj->getName() === 'void';

            $methodsCode .= sprintf(
                "
            public function $methodName($parameters)$returnType {
                \$method = new \\ReflectionMethod(\$this->realInstance, '$methodName');
                \$attrs = \$method->getAttributes(\\Din9xtr\\SourceContext\\Attribute\\AllowedSources::class);
                if (!empty(\$attrs)) {
                    \$allowed = array_map(fn(\$s) => \$s instanceof \\BackedEnum  ? \$s->value : (string)\$s,
                        \$attrs[0]->newInstance()->sources);
                    \$current = \$this->context->get()?->value;
                    if (\$current === null || !in_array(\$current, \$allowed, true)) {
                        throw new \\Din9xtr\SourceContext\Exception\SourceNotAllowedException(
                            \"Method {\$method->class}::{\$method->getName()} not allowed for source {\$current}\"
                        );
                    }
                }
                %s
            }
            ",
                $isVoid
                    ? "\$method->invokeArgs(\$this->realInstance, func_get_args());"
                    : "return \$method->invokeArgs(\$this->realInstance, func_get_args());"
            );
        }

        $code = "
        class $className $interfacesCode {
            private object \$realInstance;
            private \\Din9xtr\\SourceContext\\Contract\\SourceContextInterface \$context;

            public function __construct(object \$realInstance, \\Din9xtr\\SourceContext\\Contract\\SourceContextInterface \$context) {
                \$this->realInstance = \$realInstance;
                \$this->context = \$context;
            }

            $methodsCode

            public function __get(\$name) { return \$this->realInstance->\$name; }
            public function __set(\$name, \$value) { \$this->realInstance->\$name = \$value; }
            public function getRealInstance(): object { return \$this->realInstance; }
        }
        ";

        eval($code);

        return new $className($realInstance, $context);
    }

    private static function generateParameters(ReflectionMethod $method): string
    {
        $parameters = [];
        foreach ($method->getParameters() as $param) {
            $paramCode = '';

            if ($param->hasType()) {
                $type = $param->getType();
                $paramCode .= self::typeToString($type) . ' ProxyGenerator.php';
            }

            $paramCode .= '$' . $param->getName();

            if ($param->isDefaultValueAvailable()) {
                $paramCode .= ' = ' . var_export($param->getDefaultValue(), true);
            }

            $parameters[] = $paramCode;
        }

        return implode(', ', $parameters);
    }

    private static function typeToString(ReflectionType $type): string
    {
        if ($type instanceof ReflectionNamedType) {
            $name = $type->getName();
            return $type->allowsNull() && $name !== 'mixed'
                ? '?' . $name
                : $name;
        }

        if ($type instanceof ReflectionUnionType) {
            return implode(
                '|',
                array_map(
                    static fn(ReflectionType $t) => self::typeToString($t),
                    $type->getTypes()
                )
            );
        }

        if ($type instanceof ReflectionIntersectionType) {
            return implode(
                '&',
                array_map(
                    static fn(ReflectionType $t) => self::typeToString($t),
                    $type->getTypes()
                )
            );
        }

        return '';
    }
}
