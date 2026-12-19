<template>
    <div class="form-col-12 sm:form-col-6" v-if="variations.length > 0">
        <label v-for="variationLabel in variations.slice(0, 1)" :key="variationLabel.id" class="db-field-title required">
            {{ variationLabel.product_attribute_name }}</label>
        <select class="db-field-control" @change="selectVariation" v-model="selectedVariationIndex">
            <option value="-1">{{ $t('label.please_select') }}</option>
            <option :value="index" v-for="(variation, index) in variations" :key="variation.id">
                {{ variation.product_attribute_option_name }}
            </option>
        </select>
    </div>
    <ProductVariationsComponent v-on:method="getFinalVariation" :mode="mode" :item="item" :key="selectedVariationsKey"
                               v-if="hasValidChildVariations" :variations="selectedVariations"/>
</template>

<script>

export default {
    name: 'ProductVariationsComponent',
    props: ['variations', 'mode', 'item'],
    emits: ['method'],
    data() {
        return {
            loading: {
                isActive: false
            },
            selectedVariationIndex: -1,
            selectedVariations: [],
            finalSelectedVariation: null
        }
    },
    computed: {
        hasSelectedVariations() {
            return Array.isArray(this.selectedVariations) && this.selectedVariations.length > 0;
        },
        hasValidChildVariations() {
            return this.hasSelectedVariations && this.selectedVariations.some(v => v.product_attribute_option_name);
        },
        selectedVariationsKey() {
            return this.selectedVariations.map(v => v.id).join('-') || 'none';
        }
    },
    mounted() {
        if (this.mode === 'edit') {
            this.loading.isActive = true;
            this.$store.dispatch("productVariation/ancestorsAndSelfId", this.item.variation_id).then((resAncestor) => {
                this.loading.isActive = false;
                this.variations.map((variation, variationIndex) => {
                    resAncestor.data.data.map((list, index) => {
                        if (variation.id === list) {
                            this.loading.isActive = true;
                            this.$store.dispatch("productVariation/childrenVariation", list).then((res) => {
                                this.loading.isActive = false;
                                this.selectedVariationIndex = variationIndex;
                                this.selectedVariations = Array.isArray(res.data.data) ? res.data.data : [];
                                if (this.selectedVariationIndex !== -1) {
                                    const variation = this.variations[this.selectedVariationIndex];
                                    const validChild = this.selectedVariations.some(v => v.product_attribute_option_name);
                                    if (variation.sku || !validChild) {
                                        this.finalSelectedVariation = variation;
                                        this.getFinalVariation(this.finalSelectedVariation);
                                    } else {
                                        this.finalSelectedVariation = null;
                                        this.getFinalVariation(null);
                                    }
                                }
                            }).catch((err) => {
                                this.loading.isActive = false;
                            });
                        }
                    });
                });
            }).catch((err) => {
                this.loading.isActive = false;
            })
        }
    },
    methods: {
        selectVariation: function () {
            this.selectedVariations = [];
            const index = Number(this.selectedVariationIndex);
            if (index >= 0 && index < this.variations.length) {
                const selectedVariation = this.variations[index];
                this.$store.dispatch("productVariation/childrenVariation", selectedVariation.id).then((res) => {
                    this.selectedVariations = Array.isArray(res.data.data) ? res.data.data : [];
                    const validChild = this.selectedVariations.some(v => v.product_attribute_option_name);
                    if (selectedVariation.sku || !validChild) {
                        this.finalSelectedVariation = selectedVariation;
                        this.getFinalVariation(this.finalSelectedVariation);
                    } else {
                        this.finalSelectedVariation = null;
                        this.getFinalVariation(null);
                    }
                }).catch((err) => {
                    this.loading.isActive = false;
                    this.selectedVariations = [];
                    this.finalSelectedVariation = selectedVariation;
                    this.getFinalVariation(this.finalSelectedVariation);
                });
            } else {
                this.finalSelectedVariation = null;
                this.getFinalVariation(null);
                this.selectedVariations = [];
            }
        },
        getFinalVariation: function (variation) {
            this.$emit('method', variation);
        }
    }
}
</script>

<style scoped>
.save-btn {
    text-align: end;
    margin-top: 20px;
}
</style>
