<template>
    <LoadingComponent :props="loading" />
    <div class="col-12" id="print">
        <div class="db-card p-4 mb-8">
            <div
                class="text-center pb-3.5 border-b border-dashed border-gray-400"
            >
                <h1 class="font-bold mb-4">Credit Note</h1>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-4 rounded-xl border border-gray-100">
                    <i
                        class="lab-fill-shop text-2xl text-shopperz-blue mb-2 lab-font-size-24"
                    ></i>
                    <h4
                        class="text-sm capitalize font-semibold text-secondary mb-1.5"
                    >
                        {{ $t("label.customer") }}
                    </h4>
                    <ul class="flex flex-col gap-1">
                        <li class="flex items-start gap-1">
                            <span
                                class="text-sm capitalize font-semibold text-secondary mb-1.5"
                                >{{ $t("label.name") }}:</span
                            >
                            <span class="text-sm">
                                {{ returnOrderDetails.user?.name }},
                            </span>
                        </li>
                        <li
                            v-if="returnOrderDetails.user?.phone"
                            class="flex items-start gap-1"
                        >
                            <span
                                class="text-sm capitalize font-semibold text-secondary mb-1.5"
                                >{{ $t("label.phone") }}:</span
                            >
                            <span class="text-sm">
                                {{ returnOrderDetails.user?.phone }}
                            </span>
                        </li>
                        <li
                            v-if="returnOrderDetails.user?.email"
                            class="flex items-start gap-1"
                        >
                            <span
                                class="text-sm capitalize font-semibold text-secondary mb-1.5"
                                >{{ $t("label.email") }}:</span
                            >
                            <span class="text-sm">
                                {{ returnOrderDetails.user?.email }}
                            </span>
                        </li>
                    </ul>
                </div>
                <div class="p-4 rounded-xl border border-gray-100">
                    <i
                        class="lab-fill-file text-2xl text-success mb-2 lab-font-size-24"
                    ></i>
                    <h4
                        class="text-sm capitalize font-semibold text-secondary mb-1.5"
                    >
                        {{ $t("label.reference") }}:
                        {{ returnOrderDetails.bill_no }}
                    </h4>
                    <h4
                        class="text-sm capitalize font-semibold text-secondary mb-1.5"
                    >
                        {{ $t("label.credit_no") }}:
                        {{ returnOrderDetails.credit_no }}
                    </h4>
                    <h4
                        class="text-sm capitalize font-semibold text-secondary mb-1.5"
                    >
                        {{ $t("label.order_id") }}:
                        {{ returnOrderDetails.order_serial_no }}
                    </h4>
                    <h4
                        class="text-sm capitalize font-semibold text-secondary mb-1.5"
                    >
                        {{ $t("label.upiaddress") }}:
                        {{ returnOrderDetails.upiaddress }}
                    </h4>
                    <h4
                        class="text-sm capitalize font-semibold text-secondary mb-1.5"
                    >
                        {{ $t("label.payment_method") }}:
                        {{ returnOrderDetails.payment_method_name }}
                    </h4>
                    <ul class="flex flex-col gap-1">
                        <li class="flex items-start gap-1">
                            <span
                                class="text-sm capitalize font-semibold text-secondary mb-1.5"
                                >{{ $t("label.date") }}:</span
                            >
                            <span class="text-sm">
                                {{ returnOrderDetails.order_datetime }}
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
            <div
                class="grid grid-cols-1 md:grid-cols-1 gap-6 pt-4"
                v-if="returnOrderDetails.reason"
            >
                <div class="p-4 rounded-xl border border-gray-100">
                    <h4
                        class="text-sm capitalize font-semibold text-secondary mb-1.5"
                    >
                        {{ $t("label.reason") }}:
                    </h4>
                    <span v-html="returnOrderDetails.return_reason_name"></span>
                </div>
            </div>
        </div>
        <div class="db-card overflow-hidden">
            <div class="pl-8 py-4 pr-4">
                <div
                    class="mb-3 pb-3 border-b last:mb-0 last:border-b-0 border-gray-2"
                    v-if="returnProducts.length > 0"
                    v-for="product in returnProducts"
                    :key="product"
                >
                    <div class="flex items-center gap-3 relative">
                        <h3
                            class="absolute top-5 -left-3 text-sm w-[26px] h-[26px] leading-[26px] text-center rounded-full text-white bg-heading"
                        >
                            {{ product.quantity }}
                        </h3>
                        <img
                            class="w-16 h-16 rounded-lg flex-shrink-0"
                            :src="product.product_image"
                            alt="thumbnail"
                        />
                        <div class="flex-auto overflow-hidden">
                            <h4
                                class="text-sm capitalize whitespace-nowrap overflow-hidden text-ellipsis"
                            >
                                {{ product.product_name }}
                            </h4>
                            <p
                                class="text-sm overflow-hidden"
                                v-if="product.variation_names"
                            >
                                {{ product.variation_names }}
                            </p>
                            <div
                                class="flex flex-wrap items-center justify-between gap-4"
                            >
                                <div class="flex items-center gap-8">
                                    <span class="text-sm font-semibold">{{
                                        product.return_currency_price
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div
                class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start py-6 px-4"
            >
                <div class="p-4 rounded-xl flex flex-col gap-2.5 bg-gray-100">
                    <dl
                        v-if="
                            returnOrderDetails.creator &&
                            returnOrderDetails.creator.name
                        "
                        class="flex items-start gap-1.5"
                    >
                        <dt class="text-base font-medium text-secondary">
                            {{ $t("label.created_by") }}:
                        </dt>
                        <dd class="text-base font-medium text-secondary">
                            {{
                                returnOrderDetails.creator
                                    ? returnOrderDetails.creator.name
                                    : ""
                            }}
                        </dd>
                    </dl>
                    <dl class="flex items-start gap-1.5">
                        <dt class="text-base font-medium text-secondary">
                            {{ $t("label.created_date") }}:
                        </dt>
                        <dd class="text-base font-medium text-secondary">
                            {{ returnOrderDetails.return_datetime }}
                        </dd>
                    </dl>
                </div>

                <ul
                    class="w-full flex flex-col gap-3.5 p-4 rounded-xl border border-gray-100"
                >
                    <li class="w-full flex items-center justify-between">
                        <span class="text-base font-semibold text-secondary">{{
                            $t("label.subtotal")
                        }}</span>
                        <span class="text-base font-semibold text-secondary">{{
                            returnOrderDetails.return_total_price
                        }}</span>
                    </li>
                    <!--   <li class="w-full flex items-center justify-between">
                        <span class="text-base font-semibold text-secondary">{{
                            $t("label.tax_fee")
                        }}</span>
                        <span class="text-base font-semibold text-secondary">{{
                            returnOrderDetails.tax_currency
                        }}</span>
                    </li>
                    <li class="w-full flex items-center justify-between">
                        <span class="text-base font-semibold text-secondary">{{
                            $t("label.discount")
                        }}</span>
                        <span class="text-base font-semibold text-secondary"
                            >{{ returnOrderDetails.discount_currency }}
                        </span>
                    </li>
                    <li class="w-full flex items-center justify-between">
                        <span class="text-base font-semibold text-secondary">{{
                            $t("label.total")
                        }}</span>
                        <span class="text-base font-semibold text-secondary">{{
                            returnOrderDetails.total_currency
                        }}</span>
                    </li> -->
                </ul>
            </div>
        </div>
    </div>
    <div class="form-col-12 hidden-print">
        <div class="flex items-center justify-end gap-6">
            <button
                v-if="returnOrderDetails.file"
                @click="download()"
                type="button"
                class="flex items-center justify-center gap-1.5 h-10 px-6 rounded-3xl text-white bg-primary"
            >
                <i class="lab lab-fill-download"></i>
                <span class="capitalize text-sm font-medium">{{
                    $t("label.download")
                }}</span>
            </button>
            <PrintButtonComponent
                :props="printObj"
                :buttonClass="'flex items-center justify-center gap-1.5 h-10 px-6 rounded-3xl text-white bg-success'"
            />
        </div>
    </div>
</template>

<script>
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";
import PrintButtonComponent from "../components/buttons/PrintButtonComponent";
import LoadingComponent from "../components/LoadingComponent";

export default {
    name: "ReturnOrderShowComponent",
    components: {
        LoadingComponent,
        PrintButtonComponent,
    },
    data() {
        return {
            loading: {
                isActive: false,
            },
            printObj: {
                id: "print",
                popTitle: this.$t("menu.return_orders"),
            },
        };
    },
    mounted() {
        this.show();
    },
    computed: {
        returnOrderDetails: function () {
            return this.$store.getters["returnAndRefund/show"];
        },
        setting: function () {
            return this.$store.getters["frontendSetting/lists"];
        },
        returnProducts: function () {
            return this.$store.getters["returnAndRefund/returnProducts"];
        },
        returnOrderUser: function () {
            return this.$store.getters["returnAndRefund/returnOrderUser"];
        },
    },
    methods: {
        floatFormat: function (num) {
            return appService.floatFormat(
                num,
                this.setting.site_digit_after_decimal_point
            );
        },
        show: function () {
            if (!isNaN(this.$route.params.id)) {
                this.loading.isActive = true;
                this.$store
                    .dispatch("returnAndRefund/show", this.$route.params.id)
                    .then((res) => {
                        this.loading.isActive = false;
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                    });
            }
        },
        download: function () {
            if (!isNaN(this.$route.params.id)) {
                this.loading.isActive = true;
                this.$store
                    .dispatch("returnAndRefund/download", this.$route.params.id)
                    .then((res) => {
                        this.loading.isActive = false;
                        let fileType = "";
                        if (res.data.type) {
                            let type = res.data.type;
                            type = type.split("/");
                            fileType = type[1];
                        }
                        if (res.data.size > 0) {
                            const url = window.URL.createObjectURL(
                                new Blob([res.data])
                            );
                            const link = document.createElement("a");
                            link.href = url;
                            link.download =
                                "" +
                                this.$t("menu.return_orders") +
                                "." +
                                fileType;
                            link.click();
                            URL.revokeObjectURL(link.href);
                        } else {
                            alertService.info(
                                this.$t("menu.return_orders") +
                                    " " +
                                    this.$t("message.attachment_not_found")
                            );
                        }
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                    });
            }
        },
    },
};
</script>

<style scoped>
@media print {
    .hidden-print {
        display: none !important;
    }
}
</style>
