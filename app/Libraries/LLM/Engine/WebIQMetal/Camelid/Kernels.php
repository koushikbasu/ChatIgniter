<?php

declare(strict_types=1);

namespace App\Libraries\LLM\Engine\WebIQMetal\Camelid;

final class Kernels
{
    public const NAMES = [
        'copy_vector',
        'rmsnorm',
        'matvec',
        'q8_embedding',
        'q8_matvec',
        'rope',
        'rope_scaled',
        'attention_scores',
        'softmax_heads',
        'attention_values',
        'add_inplace',
        'swiglu',
    ];

    public static function source(): string
    {
        return <<<'METAL'
        #include <metal_stdlib>
        using namespace metal;

        kernel void copy_vector(
            device const float *input [[buffer(0)]],
            device float *output [[buffer(1)]],
            constant uint *p [[buffer(2)]],
            uint index [[thread_position_in_grid]]
        ) {
            if (index < p[0]) {
                output[index] = input[index];
            }
        }

        kernel void rmsnorm(
            device const float *input [[buffer(0)]],
            device const float *weight [[buffer(1)]],
            device float *output [[buffer(2)]],
            constant uint *p [[buffer(3)]],
            uint index [[thread_position_in_grid]],
            uint lane [[thread_index_in_simdgroup]],
            uint simdgroup [[simdgroup_index_in_threadgroup]]
        ) {
            uint size = p[0];
            threadgroup float partials[8];
            float sum = 0.0f;
            for (uint i = index; i < size; i += 256) {
                sum += input[i] * input[i];
            }
            sum = simd_sum(sum);
            if (lane == 0) {
                partials[simdgroup] = sum;
            }
            threadgroup_barrier(mem_flags::mem_threadgroup);

            if (simdgroup == 0) {
                float total = lane < 8 ? partials[lane] : 0.0f;
                total = simd_sum(total);
                if (lane == 0) {
                    partials[0] = rsqrt(
                        total / float(size) + as_type<float>(p[1])
                    );
                }
            }
            threadgroup_barrier(mem_flags::mem_threadgroup);

            float scale = partials[0];
            for (uint i = index; i < size; i += 256) {
                output[i] = weight[i] * input[i] * scale;
            }
        }

        kernel void q8_embedding(
            device const char *weight [[buffer(0)]],
            device float *output [[buffer(1)]],
            constant uint *p [[buffer(2)]],
            uint index [[thread_position_in_grid]]
        ) {
            uint columns = p[0];
            uint token = p[1];
            if (index >= columns) {
                return;
            }

            uint blocksPerRow = columns / 32;
            uint block = index / 32;
            uint lane = index % 32;
            device const char *encoded =
                weight + (token * blocksPerRow + block) * 34;
            float scale = float(*reinterpret_cast<device const half *>(encoded));
            output[index] = scale * float(encoded[2 + lane]);
        }

        kernel void q8_matvec(
            device const char *weight [[buffer(0)]],
            device const float *input [[buffer(1)]],
            device float *output [[buffer(2)]],
            constant uint *p [[buffer(3)]],
            uint index [[thread_position_in_grid]],
            uint lane [[thread_index_in_simdgroup]]
        ) {
            uint columns = p[0];
            uint rows = p[1];
            uint row = index / 32;
            if (row >= rows) {
                return;
            }

            uint blocksPerRow = columns / 32;
            uint rowOffset = row * blocksPerRow * 34;
            float partial = 0.0f;
            for (uint block = lane; block < blocksPerRow; block += 32) {
                device const char *encoded = weight + rowOffset + block * 34;
                float scale =
                    float(*reinterpret_cast<device const half *>(encoded));
                uint inputOffset = block * 32;
                float dot = 0.0f;
                for (uint i = 0; i < 32; i++) {
                    dot += float(encoded[2 + i]) * input[inputOffset + i];
                }
                partial += scale * dot;
            }
            float sum = simd_sum(partial);
            if (lane == 0) {
                output[row] = sum;
            }
        }

        kernel void matvec(
            device const float *weight [[buffer(0)]],
            device const float *input [[buffer(1)]],
            device float *output [[buffer(2)]],
            constant uint *p [[buffer(3)]],
            uint row [[thread_position_in_grid]]
        ) {
            uint columns = p[0];
            uint rows = p[1];
            if (row >= rows) {
                return;
            }

            float sum = 0.0f;
            uint offset = row * columns;
            for (uint column = 0; column < columns; column++) {
                sum += weight[offset + column] * input[column];
            }
            output[row] = sum;
        }

        kernel void rope(
            device float *query [[buffer(0)]],
            device float *key [[buffer(1)]],
            constant uint *p [[buffer(2)]],
            uint pair [[thread_position_in_grid]]
        ) {
            uint position = p[0];
            uint dimension = p[1];
            uint kvDimension = p[2];
            uint headSize = p[3];
            uint i = pair * 2;
            if (i >= dimension) {
                return;
            }

            uint headDimension = i % headSize;
            float frequency = pow(
                as_type<float>(p[4]),
                -float(headDimension) / float(headSize)
            );
            float angle = float(position) * frequency;
            float cosine = cos(angle);
            float sine = sin(angle);

            float q0 = query[i];
            float q1 = query[i + 1];
            query[i] = q0 * cosine - q1 * sine;
            query[i + 1] = q0 * sine + q1 * cosine;

            if (i < kvDimension) {
                float k0 = key[i];
                float k1 = key[i + 1];
                key[i] = k0 * cosine - k1 * sine;
                key[i + 1] = k0 * sine + k1 * cosine;
            }
        }

        kernel void rope_scaled(
            device float *query [[buffer(0)]],
            device float *key [[buffer(1)]],
            device const float *factors [[buffer(2)]],
            constant uint *p [[buffer(3)]],
            uint pair [[thread_position_in_grid]]
        ) {
            uint position = p[0];
            uint dimension = p[1];
            uint kvDimension = p[2];
            uint headSize = p[3];
            uint i = pair * 2;
            if (i >= dimension) {
                return;
            }

            uint headDimension = i % headSize;
            float frequency = pow(
                as_type<float>(p[4]),
                -float(headDimension) / float(headSize)
            ) / factors[headDimension / 2];
            float angle = float(position) * frequency;
            float cosine = cos(angle);
            float sine = sin(angle);

            float q0 = query[i];
            float q1 = query[i + 1];
            query[i] = q0 * cosine - q1 * sine;
            query[i + 1] = q0 * sine + q1 * cosine;

            if (i < kvDimension) {
                float k0 = key[i];
                float k1 = key[i + 1];
                key[i] = k0 * cosine - k1 * sine;
                key[i + 1] = k0 * sine + k1 * cosine;
            }
        }

        kernel void attention_scores(
            device const float *query [[buffer(0)]],
            device const float *keyCache [[buffer(1)]],
            device float *attention [[buffer(2)]],
            constant uint *p [[buffer(3)]],
            uint index [[thread_position_in_grid]]
        ) {
            uint position = p[0];
            uint heads = p[1];
            uint headSize = p[2];
            uint kvDimension = p[3];
            uint kvMultiplier = p[4];
            uint sequenceLength = p[5];
            uint timeCount = position + 1;
            uint head = index / timeCount;
            uint time = index % timeCount;
            if (head >= heads) {
                return;
            }

            uint queryOffset = head * headSize;
            uint keyOffset = time * kvDimension + (head / kvMultiplier) * headSize;
            float score = 0.0f;
            for (uint i = 0; i < headSize; i++) {
                score += query[queryOffset + i] * keyCache[keyOffset + i];
            }
            attention[head * sequenceLength + time] = score * rsqrt(float(headSize));
        }

        kernel void softmax_heads(
            device float *attention [[buffer(0)]],
            constant uint *p [[buffer(1)]],
            uint head [[thread_position_in_grid]]
        ) {
            uint position = p[0];
            uint heads = p[1];
            uint sequenceLength = p[2];
            if (head >= heads) {
                return;
            }

            uint base = head * sequenceLength;
            float maximum = attention[base];
            for (uint time = 1; time <= position; time++) {
                maximum = max(maximum, attention[base + time]);
            }

            float sum = 0.0f;
            for (uint time = 0; time <= position; time++) {
                float value = exp(attention[base + time] - maximum);
                attention[base + time] = value;
                sum += value;
            }
            for (uint time = 0; time <= position; time++) {
                attention[base + time] /= sum;
            }
        }

        kernel void attention_values(
            device const float *valueCache [[buffer(0)]],
            device const float *attention [[buffer(1)]],
            device float *output [[buffer(2)]],
            constant uint *p [[buffer(3)]],
            uint index [[thread_position_in_grid]]
        ) {
            uint position = p[0];
            uint dimension = p[1];
            uint headSize = p[2];
            uint kvDimension = p[3];
            uint kvMultiplier = p[4];
            uint sequenceLength = p[5];
            if (index >= dimension) {
                return;
            }

            uint head = index / headSize;
            uint inHead = index % headSize;
            uint valueHead = head / kvMultiplier;
            float sum = 0.0f;
            for (uint time = 0; time <= position; time++) {
                uint valueIndex = time * kvDimension + valueHead * headSize + inHead;
                sum += attention[head * sequenceLength + time] * valueCache[valueIndex];
            }
            output[index] = sum;
        }

        kernel void add_inplace(
            device float *left [[buffer(0)]],
            device const float *right [[buffer(1)]],
            constant uint *p [[buffer(2)]],
            uint index [[thread_position_in_grid]]
        ) {
            if (index < p[0]) {
                left[index] += right[index];
            }
        }

        kernel void swiglu(
            device float *first [[buffer(0)]],
            device const float *second [[buffer(1)]],
            constant uint *p [[buffer(2)]],
            uint index [[thread_position_in_grid]]
        ) {
            if (index < p[0]) {
                float value = first[index];
                value *= 1.0f / (1.0f + exp(-value));
                first[index] = value * second[index];
            }
        }
        METAL;
    }
}
