<template>
    <dl v-if="variations.length > 0" class="flex flex-wrap items-center gap-x-6 gap-y-3 mb-6">
        <dt class="capitalize text-lg font-semibold">
            {{ variations[0].product_attribute_name }}:
        </dt>

        <dd class="flex flex-wrap items-center gap-3">
            <button v-for="(variation, index) in variations" :key="index" @click="selectVariation(variation)"
                :class="selectedVariationId === variation.id ? 'text-white bg-primary' : ''" type="button"
                class="px-3 h-8 leading-8 text-center rounded-full text-sm font-medium capitalize flex-shrink-0 cursor-pointer text-secondary bg-[#F7F7FC]">
                {{ variation.product_attribute_option_name }}
            </button>
        </dd>
    </dl>
</template>

<script>
export default {
    name: "VariationComponent",
    props: {
        variations: { type: Array },
        method: { type: Function }
    },
    data() {
        return {
            selectedVariationId: null,
            finalSelectedVariation: null
        }
    },
    methods: {
        selectVariation(variation) {
            this.selectedVariationId = variation.id;

            // Directly treat as final variation
            this.finalSelectedVariation = variation;

            // Send to parent
            this.method(this.finalSelectedVariation);
        }
    }
}
</script>