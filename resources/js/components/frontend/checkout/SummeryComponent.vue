<template>
    <div class="bg-white rounded-2xl shadow-card">
        <div class="p-4 border-b border-[#EFF0F6]">
            <h3 class="text-lg font-semibold capitalize">
                {{ $t("label.order_summary") }}
            </h3>
        </div>

        <ul class="flex flex-col gap-3 p-4 border-b border-[#EFF0F6]">
            <li class="flex items-center justify-between">
                <span class="capitalize">{{ $t("label.subtotal") }}</span>
                <span class="font-medium">{{
                    currencyFormat(
                        subtotal,
                        setting.site_digit_after_decimal_point,
                        setting.site_default_currency_symbol,
                        setting.site_currency_position
                    )
                }}</span>
            </li>
            <li class="flex items-center justify-between">
                <span class="capitalize">{{ $t("label.discount") }}</span>
                <span class="font-medium">{{
                    currencyFormat(
                        discount,
                        setting.site_digit_after_decimal_point,
                        setting.site_default_currency_symbol,
                        setting.site_currency_position
                    )
                }}</span>
            </li>
            <li class="flex items-center justify-between">
                <span class="capitalize">{{
                    $t("label.shipping_charge")
                    }}</span>
                <span class="font-medium">{{
                    currencyFormat(
                        shippingCharge,
                        setting.site_digit_after_decimal_point,
                        setting.site_default_currency_symbol,
                        setting.site_currency_position
                    )
                }}</span>
            </li>
            <li class="flex items-center justify-between" v-if="!sameState">
                <span class="capitalize">{{ $t("label.tax") }}</span>
                <span class="font-medium">{{
                    currencyFormat(
                        totalTax,
                        setting.site_digit_after_decimal_point,
                        setting.site_default_currency_symbol,
                        setting.site_currency_position
                    )
                }}</span>
            </li>
            <li class="flex items-center justify-between" v-if="sameState">
                <span class="capitalize">{{ $t("label.cgst") }}</span>
                <span class="font-medium">{{
                    currencyFormat(
                        totalTax / 2,
                        setting.site_digit_after_decimal_point,
                        setting.site_default_currency_symbol,
                        setting.site_currency_position
                    )
                }}</span>
            </li>
            <li class="flex items-center justify-between" v-if="sameState">
                <span class="capitalize">{{ $t("label.sgst") }}</span>
                <span class="font-medium">{{
                    currencyFormat(
                        totalTax / 2,
                        setting.site_digit_after_decimal_point,
                        setting.site_default_currency_symbol,
                        setting.site_currency_position
                    )
                }}</span>
            </li>
        </ul>
        <div class="p-4">
            <dl class="flex items-center justify-between">
                <dt class="font-semibold capitalize">
                    {{ $t("label.total") }}
                </dt>
                <dd class="font-semibold">
                    {{
                        currencyFormat(
                            total,
                            setting.site_digit_after_decimal_point,
                            setting.site_default_currency_symbol,
                            setting.site_currency_position
                        )
                    }}
                </dd>
            </dl>
        </div>
        <div class="flex-col-reverse sm:flex-row items-center justify-between gap-5 mt-10">
            <router-link :to="{ name: 'frontend.home' }"
                class="field-button font-semibold tracking-wide normal-case text-secondary bg-[#F7F7FC]">
                Add More Product
            </router-link>


        </div>
    </div>
</template>

<script>
import appService from "../../../services/appService";

export default {
    name: "SummeryComponent",
    computed: {
        setting: function () {
            return this.$store.getters["frontendSetting/lists"];
        },
        subtotal: function () {
            return this.$store.getters["frontendCart/subtotal"];
        },
        discount: function () {
            return this.$store.getters["frontendCart/discount"];
        },
        adjustedDiscount: function () {
            if (
                Object.keys(this.paymentMethod).length > 0 &&
                this.paymentMethod.slug !== "cashondelivery" &&
                this.paymentMethod.slug !== "credit"
            ) {
                return this.discount;
            }
            return this.discount;
        },
        totalTax: function () {
            return this.$store.getters["frontendCart/totalTax"];
        },
        shippingCharge: function () {
            return this.$store.getters["frontendCart/shippingCharge"];
        },
        total: function () {
            return this.$store.getters["frontendCart/total"];
        },
        sameState: function () {
            return this.$store.getters["frontendCart/sameState"];
        },
        paymentMethod: function () {
            return this.$store.getters["frontendCart/paymentMethod"];
        },
        adjustedTotal: function () {
            if (
                Object.keys(this.paymentMethod).length > 0 &&
                this.paymentMethod.slug !== "cashondelivery" &&
                this.paymentMethod.slug !== "credit"
            ) {
                return this.total;
            }
            return this.total;
        },
    },
    methods: {
        currencyFormat(amount, decimal, currency, position) {
            return appService.currencyFormat(
                amount,
                decimal,
                currency,
                position
            );
        },
    },
};
</script>
