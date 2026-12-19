<template>
    <LoadingComponent :props="loading" />
    <div class="col-12" id="print">
        <div class="db-card p-4">
            <div class="text-center pb-3.5 border-b border-dashed border-gray-400">
                <h1 class="font-bold mb-4">Credit Note</h1>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-4 rounded-xl border border-gray-100">
                    <i class="lab-fill-shop text-2xl text-shopperz-blue mb-2 lab-font-size-24"></i>
                    <h4 class="text-sm capitalize font-semibold text-secondary mb-1.5">
                        {{ $t("label.customer") }}
                    </h4>
                    <ul class="flex flex-col gap-1">
                        <li class="flex items-start gap-1">
                            <span class="text-sm capitalize font-semibold text-secondary mb-1.5">{{ $t("label.name")
                            }}:</span>
                            <span class="text-sm">
                                {{ orderUser.name }},
                            </span>
                        </li>
                        <li class="flex items-start gap-1" v-if="orderUser.phone">
                            <span class="text-sm capitalize font-semibold text-secondary mb-1.5">{{ $t("label.phone")
                            }}:</span>
                            <span class="text-sm">
                                {{ orderUser.phone }}
                            </span>
                        </li>
                        <li class="flex items-start gap-1" v-if="orderUser.email">
                            <span class="text-sm capitalize font-semibold text-secondary mb-1.5">{{ $t("label.email")
                            }}:</span>
                            <span class="text-sm">
                                {{ orderUser.email }}
                            </span>
                        </li>
                        <li class="flex items-start gap-1" v-if="orderUser.gst_number">
                            <span class="text-sm capitalize font-semibold text-secondary mb-1.5">GST Number:</span>
                            <span class="text-sm">
                                {{ orderUser.gst_number }}
                            </span>
                        </li>
                    </ul>
                </div>
                <div class="p-4 rounded-xl border border-gray-100">
                    <i class="lab-fill-file text-2xl text-success mb-2 lab-font-size-24"></i>
                    <h4 class="text-sm capitalize font-semibold text-secondary mb-1.5">
                        {{ $t("label.reference") }}:
                        {{ order.bill_no }}
                    </h4>
                    <h4 class="text-sm capitalize font-semibold text-secondary mb-1.5">
                        {{ $t("label.credit_no") }}:
                        {{ order.credit_no }}
                    </h4>
                    <h4 class="text-sm capitalize font-semibold text-secondary mb-1.5">
                        {{ $t("label.order_id") }}:
                        {{ order.order_serial_no }}
                    </h4>
                    <!-- <h4 class="text-sm capitalize font-semibold text-secondary mb-1.5">
                        {{ $t("label.upiaddress") }}:
                        {{ returnOrderDetails.upiaddress }}
                    </h4> -->
                    <!-- <h4 class="text-sm capitalize font-semibold text-secondary mb-1.5">
                        {{ $t("label.payment_method") }}:
                        {{ $t("label.cash") }}
                    </h4> -->
                    <ul class="flex flex-col gap-1">
                        <li class="flex items-start gap-1">
                            <span class="text-sm capitalize font-semibold text-secondary mb-1.5">{{ $t("label.date")
                            }}:</span>
                            <span class="text-sm">
                                {{ order.order_datetime }}
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-12 sm:col-6">
            <div class="db-card">
                <div class="db-card-header">
                    <h3 class="db-card-title">{{ $t("label.order_details") }}</h3>
                </div>
                <div class="db-card-body">
                    <div class="pl-3">
                        <div class="mb-3 pb-3 border-b last:mb-0 last:pb-0 last:border-b-0 border-gray-2"
                            v-for="product in filteredProducts" :key="product">
                            <div class="flex items-center gap-3 relative">
                                <h3
                                    class="absolute top-5 -left-3 text-sm w-[26px] h-[26px] leading-[26px] text-center rounded-full text-white bg-heading">
                                    {{ product.quantity }}
                                </h3>
                                <img class="w-16 h-16 rounded-lg flex-shrink-0" :src="product.product_image"
                                    alt="thumbnail" />
                                <div class="flex-auto overflow-hidden">
                                    <h4 :class="!product.variation_names ? 'mb-4' : ''
                                        " class="text-sm capitalize whitespace-nowrap overflow-hidden text-ellipsis">
                                        {{ product.product_name }}
                                    </h4>
                                    <p class="text-sm overflow-hidden">
                                        {{ product.variation_names }}
                                    </p>
                                    <div class="flex flex-wrap items-center justify-between gap-4">
                                        <div class="flex items-center gap-8">
                                            <span class="text-sm font-semibold">
                                                {{
                                                    product.total_currency_price
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
    <div class="form-col-12 hidden-print">
        <div class="flex items-center justify-end gap-6">

            <PrintButtonComponent :props="printObj"
                :buttonClass="'flex items-center justify-center gap-1.5 h-10 px-6 rounded-3xl text-white bg-success'" />
        </div>
    </div>
</template>

<script>
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";
import PrintButtonComponent from "../components/buttons/PrintButtonComponent";
import LoadingComponent from "../components/LoadingComponent";

export default {
    name: "PosOrderShowComponent",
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
                popTitle: this.$t("POS Order"),
            },
        };
    },
    mounted() {
        this.show();
    },
    computed: {

        order: function () {
            return this.$store.getters["posOrder/show"];
        },
        orderProducts: function () {
            return this.$store.getters["posOrder/orderProducts"];
        },
        filteredProducts() {
            let products = this.orderProducts;

            if (!Array.isArray(products)) {
                products = Object.values(products || {});
            }

            return products.filter(product => product.rto_status);
        },
        orderUser: function () {
            return this.$store.getters["posOrder/orderUser"];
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
                    .dispatch("posOrder/show", this.$route.params.id)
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
                    .dispatch("posOrder/download", this.$route.params.id)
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
                                this.$t("POS Order") +
                                "." +
                                fileType;
                            link.click();
                            URL.revokeObjectURL(link.href);
                        } else {
                            alertService.info(
                                this.$t("POS Order") +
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
