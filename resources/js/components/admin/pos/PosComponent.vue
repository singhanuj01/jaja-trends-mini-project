<template>
    <LoadingComponent :props="loading" />
    <div class="md:w-[calc(100%-340px)] lg:w-[calc(100%-320px)] xl:w-[calc(100%-377px)]">
        <form class="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-4" @submit.prevent="search">
            <div
                class="col-span-2 lg:col-span-1 flex items-center h-10 px-3 rounded-md border border-[#EFF0F6] bg-white">
                <button type="submit" class="lab-line-search ltr:mr-2 rtl:ml-2"></button>
                <input type="search" v-model="props.search.name" :placeholder="$t('label.search_here')"
                    class="w-full" />
            </div>
            <div class="db-field">
                <vue-select v-model="checkoutProps.form.category"
                    class="db-field-control appearance-none cursor-pointer f-b-custom-select" id="customer"
                    :options="categories" label-by="option" value-by="id" :closeOnSelect="true" :searchable="true"
                    :clearOnClose="true" :placeholder="$t('label.select_category')"
                    :search-placeholder="$t('label.search_category')" @update:modelValue="setCategory($event)" />
            </div>
            <div class="db-field">
                <vue-select v-model="checkoutProps.form.brand" class="db-field-control appearance-none cursor-pointer"
                    id="customer" :options="brands" label-by="name" value-by="id" :closeOnSelect="true"
                    :searchable="true" :clearOnClose="true" :placeholder="$t('label.select_brand')"
                    :search-placeholder="$t('label.search_brand')" @update:modelValue="setBrand($event)" />
            </div>
        </form>
        <ProductListComponent v-if="products.length > 0" :products="products" />
    </div>

    <div
        class="db-pos-cartDiv fixed top-0 ltr:right-0 rtl:left-0 w-full h-screen rounded-none z-50 md:z-10 md:top-[85px] ltr:md:right-5 rtl:md:left-5 md:w-[322px] lg:w-[305px] xl:w-[360px] md:h-[calc(100vh-85px)] md:rounded-lg overflow-y-auto thin-scrolling bg-white">
        <div class="p-4">
            <div class="md:hidden text-right mb-3">
                <button class="db-pos-cartCls">
                    <i class="lab-line-circle-cross text-lg text-[#E93C3C]"></i>
                </button>
            </div>
            <div class="db-field mb-3">
                <input type="datetime-local" v-model="checkoutProps.form.order_date" class="db-field-control" />
            </div>
            <div class="db-field mb-3">
                <vue-select
                    class="db-field-control text-sm rounded-lg appearance-none cursor-pointer text-heading border-[#D9DBE9]"
                    id="customer" v-model="checkoutProps.form.customer_id" :options="customers" label-by="name"
                    value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                    :placeholder="$t('label.select_customer')" :search-placeholder="$t('label.search_customer')" />
            </div>
            <div class="db-field mb-3">
                <vue-select
                    class="db-field-control text-sm rounded-lg appearance-none cursor-pointer text-heading border-[#D9DBE9]"
                    id="customer" v-model="checkoutProps.form.outlet_id" :options="outlets" label-by="name"
                    value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                    :placeholder="$t('label.select_outlet')" :search-placeholder="$t('label.search_outlet')" />
            </div>
        </div>

        <div v-if="carts.length === 0" class="flex items-center justify-center">
            <img class="w-52" :src="setting.image_cart" alt="empty" />
        </div>

        <ul v-if="carts.length > 0" class="p-4">
            <li v-for="(cart, index) in carts"
                class="flex items-start gap-3 pb-4 mb-4 border-b last:mb-0 last:pb-0 last:border-none border-gray-100">
                <img :src="cart.image" alt="products" class="w-28 rounded-lg flex-shrink-0" />
                <div class="relative w-full overflow-hidden">
                    <h4 class="font-semibold capitalize whitespace-nowrap overflow-hidden text-ellipsis mb-1">
                        {{ cart.name }}
                    </h4>
                    <div v-if="cart.variation_id > 0" class="flex flex-wrap mb-2">
                        <span class="text-xs capitalize inline-flex items-center">{{ cart.variation_names }}</span>
                    </div>
                    <div class="flex flex-wrap gap-3 mb-3">
                        <span class="font-semibold font-sans">
                            {{
                                currencyFormat(
                                    cart.price,
                                    setting.site_digit_after_decimal_point,
                                    setting.site_default_currency_symbol,
                                    setting.site_currency_position,
                                )
                            }}
                        </span>
                        <del v-if="cart.discount > 0" class="font-semibold font-sans text-[#FF6262]">
                            {{
                                currencyFormat(
                                    cart.old_price,
                                    setting.site_digit_after_decimal_point,
                                    setting.site_default_currency_symbol,
                                    setting.site_currency_position,
                                )
                            }}
                        </del>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center justify-between min-w-[90px] px-2 py-1 rounded-full bg-[#F7F7FC]">
                            <button @click.prevent="quantityDecrement(index, cart)" type="button" :class="cart.quantity === 1
                                ? 'cursor-not-allowed'
                                : ''
                                "
                                class="lab-fill-circle-minus text-lg leading-none transition-all duration-300 hover:text-primary"></button>
                            <input v-on:keypress="onlyNumber($event)" v-on:keyup="quantityUp(index, cart, $event)"
                                type="number" :value="cart.quantity"
                                class="text-center w-full h-5 text-sm font-medium" />
                            <button :class="cart.quantity >= cart.stock
                                ? 'cursor-not-allowed'
                                : ''
                                " @click.prevent="quantityIncrement(index, cart)" type="button"
                                class="lab-fill-circle-plus text-lg leading-none transition-all duration-300 hover:text-primary"></button>
                        </div>
                        <button @click.prevent="removeProduct(index)"
                            class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FFF4F4] text-[#E93C3C] transition-all duration-300 hover:bg-[#E93C3C] hover:text-white">
                            <i class="lab-line-trash text-sm"></i>
                            <span class="text-xs font-medium capitalize hidden sm:block">{{ $t("button.remove")
                                }}</span>
                        </button>
                    </div>
                </div>
            </li>
        </ul>

        <div class="p-4">
            <div class="flex h-[38px] mb-4" v-if="carts.length > 0">
                <div class="db-field-down-arrow">
                    <select v-model="discountType"
                        class="w-[120px] h-full cursor-pointer text-sm font-client ltr:rounded-tl ltr:rounded-bl rtl:rounded-tr rtl:rounded-br appearance-none border ltr:pl-3 rtl:pr-3 text-heading border-[#EFF0F6]">
                        <option :value="discountTypeEnum.PERCENTAGE">
                            {{ $t("label.percentage") }}
                        </option>
                        <option :value="discountTypeEnum.FIXED">
                            {{ $t("label.fixed") }}
                        </option>
                    </select>
                </div>
                <input v-model="discount" type="text" v-on:keypress="floatNumber($event)"
                    :placeholder="$t('label.add_discount')"
                    class="w-full h-full border-t border-b px-3 border-[#EFF0F6]" />
                <button @click.prevent="applyDiscount" type="submit"
                    class="flex-shrink-0 w-16 h-full text-sm font-medium font-client capitalize ltr:rounded-tr ltr:rounded-br rtl:rounded-tl rtl:rounded-bl text-white bg-[#008BBA]">
                    {{ $t("button.apply") }}
                </button>
            </div>
            <small class="db-field-alert" v-if="discountErrorMessage">{{
                discountErrorMessage
                }}</small>
            <ul class="flex flex-col gap-1.5 mb-4">
                <li class="flex items-center justify-between">
                    <span class="text-sm font-client capitalize leading-6 text-[#2E2F38]">
                        {{ $t("label.sub_total") }}
                    </span>
                    <span class="text-sm font-client capitalize leading-6 text-[#2E2F38]">
                        {{
                            currencyFormat(
                                subtotal,
                                setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol,
                                setting.site_currency_position,
                            )
                        }}
                    </span>
                </li>
                <li class="flex items-center justify-between">
                    <span class="text-sm font-client capitalize leading-6">{{
                        $t("label.discount")
                        }}</span>
                    <span class="text-sm font-client capitalize leading-6">
                        {{
                            currencyFormat(
                                posDiscount,
                                setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol,
                                setting.site_currency_position,
                            )
                        }}
                    </span>
                </li>
                <li class="flex items-center justify-between" v-if="!sameStateOutlet">
                    <span class="text-sm font-client capitalize leading-6">{{
                        $t("label.tax")
                        }}</span>
                    <span class="text-sm font-client capitalize leading-6">
                        {{
                            currencyFormat(
                                totalTax,
                                setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol,
                                setting.site_currency_position,
                            )
                        }}
                    </span>
                </li>
                <li class="flex items-center justify-between" v-if="sameStateOutlet">
                    <span class="text-sm font-client capitalize leading-6">{{
                        $t("label.cgst")
                        }}</span>
                    <span class="text-sm font-client capitalize leading-6">
                        {{
                            currencyFormat(
                                totalTax / 2,
                                setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol,
                                setting.site_currency_position,
                            )
                        }}
                    </span>
                </li>
                <li class="flex items-center justify-between" v-if="sameStateOutlet">
                    <span class="text-sm font-client capitalize leading-6">{{
                        $t("label.sgst")
                        }}</span>
                    <span class="text-sm font-client capitalize leading-6">
                        {{
                            currencyFormat(
                                totalTax / 2,
                                setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol,
                                setting.site_currency_position,
                            )
                        }}
                    </span>
                </li>


                <li class="flex items-center justify-between">
                    <span class="text-sm font-medium font-client capitalize leading-6 text-[#2E2F38]">
                        {{ $t("label.total") }}
                    </span>
                    <span class="text-sm font-medium font-client capitalize leading-6 text-[#2E2F38]">
                        {{
                            currencyFormat(
                                subtotal + totalTax - posDiscount,
                                setting.site_digit_after_decimal_point,
                                setting.site_default_currency_symbol,
                                setting.site_currency_position,
                            )
                        }}
                    </span>
                </li>
            </ul>
            <div class="flex items-center justify-center gap-6" v-if="carts.length > 0">
                <button @click.prevent="resetCart"
                    class="capitalize text-sm font-medium leading-6 font-client w-full text-center rounded-3xl py-2 text-white bg-[#FB4E4E]">
                    {{ $t("button.cancel") }}
                </button>
                <button @click.prevent="orderSubmit"
                    class="capitalize text-sm font-medium leading-6 font-client w-full text-center rounded-3xl py-2 text-white bg-[#1AB759]">
                    {{ $t("button.order") }}
                </button>
            </div>
        </div>
    </div>

    <button
        class="db-pos-cartBtn fixed md:hidden bottom-0 left-0 z-10 w-full h-14 py-4 text-center flex items-center justify-center shadow-xl-top gap-3 bg-primary text-white">
        <i class="lab-fill-bag text-xl"></i>
        <span class="text-base font-medium">
            {{ totalProducts() }} {{ $t("label.products") }} -
            {{
                currencyFormat(
                    subtotal + totalTax - posDiscount,
                    setting.site_digit_after_decimal_point,
                    setting.site_default_currency_symbol,
                    setting.site_currency_position,
                )
            }}</span>
    </button>

    <ReceiptComponent :order="order" />
</template>
<script>
import LoadingComponent from "../components/LoadingComponent";
import ProductListComponent from "./ProductListComponent";
import sourceEnum from "../../../enums/modules/sourceEnum";
import orderTypeEnum from "../../../enums/modules/orderTypeEnum";
import statusEnum from "../../../enums/modules/statusEnum";
import paymentTypeEnum from "../../../enums/modules/paymentTypeEnum";
import roleEnum from "../../../enums/modules/roleEnum";
import appService from "../../../services/appService";
import discountTypeEnum from "../../../enums/modules/discountTypeEnum";
import alertService from "../../../services/alertService";
import targetService from "../../../services/targetService";
import ReceiptComponent from "./ReceiptComponent";

export default {
    name: "PosComponent",
    components: {
        ReceiptComponent,
        LoadingComponent,
        ProductListComponent,
    },
    errorCaptured(err, instance, info) {
        console.error("POS Component Error:", err);
        console.error("Error Info:", info);
        return false;
    },

    data() {
        return {
            loading: {
                isActive: false,
            },
            order: {},
            discount: null,
            checkoutProps: {
                form: {
                    customer_id: null,
                    outlet_id: null,
                    category: null,
                    brand: null,
                    discount: 0,
                    total: 0,
                    order_date: null,
                },
            },
            props: {
                search: {
                    paginate: 0,
                    order_column: "id",
                    order_type: "asc",
                    name: "",
                    product_category_id: "",
                    product_brand_id: "",
                    status: statusEnum.ACTIVE,
                },
            },
            searchProps: {
                paginate: 0,
                order_column: "id",
                order_type: "asc",
                status: statusEnum.ACTIVE,
            },
            settings: {
                itemsToShow: 6.2,
                wrapAround: false,
                snapAlign: "start",
            },
            statusEnum: statusEnum,
            discountTypeEnum: discountTypeEnum,
            discountType: discountTypeEnum.PERCENTAGE,
            discountErrorMessage: "",
            form: {},
        };
    },
    computed: {
        setting: function () {
            return this.$store.getters["frontendSetting/lists"];
        },
        categories: function () {
            return this.$store.getters["productCategory/depthTrees"];
        },
        brands: function () {
            return this.$store.getters["productBrand/lists"];
        },
        products: function () {
            return this.$store.getters["product/lists"];
        },
        // filteredProducts() {
        //     return this.products.filter(
        //         product => product.product_type === 5
        //     );
        // },
        customers: function () {
            return this.$store.getters["user/lists"];
        },
        outlets: function () {
            return this.$store.getters["outlet/lists"];
        },
        carts: function () {
            return this.$store.getters["posCart/lists"];
        },
        subtotal: function () {
            return this.$store.getters["posCart/subtotal"];
        },
        total: function () {
            return this.$store.getters["posCart/total"];
        },
        posCartDiscount: function () {
            return this.$store.getters["posCart/discount"];
        },
        totalTax: function () {
            return this.$store.getters["posCart/totalTax"];
        },
        posCartProducts: function () {
            return this.$store.getters["posCart/lists"];
        },
        posDiscount: function () {
            return this.$store.getters["posCart/discount"];
        },
        sameStateOutlet: function () {
            return this.$store.getters["frontendCart/sameStateOutlet"];
        },
    },
    mounted() {
        const now = new Date();

        const formatted =
            now.getFullYear() +
            "-" +
            String(now.getMonth() + 1).padStart(2, "0") +
            "-" +
            String(now.getDate()).padStart(2, "0") +
            "T" +
            String(now.getHours()).padStart(2, "0") +
            ":" +
            String(now.getMinutes()).padStart(2, "0");

        this.checkoutProps.form.order_date = formatted;

        this.productCategories();
        this.productBrands();
        this.productList();
        this.fetchOutlets();
        try {
            this.loading.isActive = true;
            this.$store
                .dispatch("user/lists", {
                    order_column: "id",
                    order_type: "asc",
                    status: statusEnum.ACTIVE,
                    role_id: roleEnum.CUSTOMER,
                })
                .then((res) => {
                    this.checkoutProps.form.customer_id = res.data.data[0].id;

                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });

            this.loading.isActive = true;
            this.$store
                .dispatch("company/lists")
                .then((res) => {
                    this.company.name = res.data.data.company_name;
                    this.company.email = res.data.data.company_email;
                    this.company.phone = res.data.data.company_phone;
                    this.company.address = res.data.data.company_address;
                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        } catch (err) {
            this.loading.isActive = false;
        }
    },
    methods: {
        hideTarget: function (id, cClass) {
            targetService.hideTarget(id, cClass);
        },
        fetchOutlets() {
            this.$store
                .dispatch("outlet/lists", { page: 1, per_page: 100 }) // bulk fetch for POS
                .then((res) => {
                    console.log("Outlets fetched:", res.data.data);
                    if (res.data.data && res.data.data.length > 0) {
                        // optionally select default outlet
                        this.checkoutProps.form.outlet_id = res.data.data[0].id;
                    }
                })
                .catch((err) => {
                    console.error("Failed to fetch outlets:", err);
                });
        },
        onlyNumber: function (e) {
            return appService.onlyNumber(e);
        },
        floatNumber: function (e) {
            return appService.floatNumber(e);
        },
        currencyFormat(amount, decimal, currency, position) {
            return appService.currencyFormat(
                amount,
                decimal,
                currency,
                position,
            );
        },
        floatFormat(amount, decimal) {
            return appService.floatFormat(amount, decimal);
        },
        search: function () {
            this.productList();
        },
        productCategories: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store
                .dispatch("productCategory/depthTrees", this.searchProps)
                .then((res) => {
                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
        productBrands: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store
                .dispatch("productBrand/lists", this.searchProps)
                .then((res) => {
                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
        productList: function (page = 1) {
            this.loading.isActive = true;
            this.props.search.page = page;
            this.$store
                .dispatch("product/lists", this.props.search)
                .then((res) => {
                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
        setCategory: function (id) {
            this.props.search.product_category_id = id;
            this.productList();
        },
        setBrand: function (id) {
            this.props.search.product_brand_id = id;
            this.productList();
        },
        quantityUp: function (id, product, e) {
            let quantity = e.target.value;

            if (quantity === 0 || quantity < 0 || quantity === "0") {
                quantity = 1;
            }
            if (quantity > product.stock) {
                quantity = product.stock;
            }
            this.$store
                .dispatch("posCart/quantity", { id: id, status: quantity })
                .then()
                .catch();
        },
        quantityIncrement: function (id, product) {
            let quantity = product.quantity;
            quantity++;
            if (quantity <= 0) {
                quantity = 1;
            }

            if (quantity > product.stock) {
                quantity--;
            }
            this.$store
                .dispatch("posCart/quantity", { id: id, status: quantity })
                .then()
                .catch();
        },
        quantityDecrement: function (id, product) {
            let quantity = product.quantity;
            quantity--;
            if (quantity <= 0) {
                quantity = 1;
            }
            this.$store
                .dispatch("posCart/quantity", { id: id, status: quantity })
                .then()
                .catch();
        },
        removeProduct: function (id) {
            this.$store.dispatch("posCart/remove", { id: id }).then().catch();
        },
        applyDiscount: function () {
            this.discountErrorMessage = "";
            if (this.discountType === discountTypeEnum.FIXED) {
                if (this.subtotal < this.discount) {
                    this.discountErrorMessage = this.$t(
                        "message.discount_fixed_error_message",
                    );
                } else {
                    this.checkoutProps.form.discount = parseFloat(
                        +this.discount,
                    ).toFixed(this.setting.site_digit_after_decimal_point);
                    this.$store
                        .dispatch(
                            "posCart/discount",
                            this.checkoutProps.form.discount,
                        )
                        .then()
                        .catch();
                }
            } else {
                if (this.discount > 100) {
                    this.discountErrorMessage = this.$t(
                        "message.discount_error_message",
                    );
                } else {
                    this.checkoutProps.form.discount = parseFloat(
                        (this.subtotal * this.discount) / 100,
                    ).toFixed(this.setting.site_digit_after_decimal_point);
                    this.$store
                        .dispatch(
                            "posCart/discount",
                            this.checkoutProps.form.discount,
                        )
                        .then()
                        .catch();
                }
            }
        },
        resetCart: function () {
            this.$store
                .dispatch("posCart/resetCart")
                .then((res) => { })
                .catch();
        },
        orderSubmit: function () {
            this.loading.isActive = true;

            // 🔴 1. PRODUCTS NORMALIZATION (SAME AS FRONTEND ORDER)
            const safeProducts = this.posCartProducts.map((p) => {
                const quantity = Number(p.quantity || 1);
                const price = Number(p.price || 0);

                const hsncode = p.hsncode ?? "";

                const taxes = Array.isArray(p.taxes)
                    ? p.taxes.map((t) => ({
                        ...t,
                        tax_amount:
                            t.tax_amount !== undefined
                                ? Number(t.tax_amount)
                                : Number(
                                    (
                                        (price *
                                            quantity *
                                            Number(t.tax_rate || 0)) /
                                        100
                                    ).toFixed(2),
                                ),
                    }))
                    : [];

                const total_tax =
                    p.total_tax !== undefined
                        ? Number(p.total_tax)
                        : Number(
                            taxes.reduce(
                                (sum, t) => sum + Number(t.tax_amount || 0),
                                0,
                            ),
                        );

                return {
                    ...p,
                    hsncode: hsncode,
                    taxes: taxes,
                    discount: Number(p.discount || 0),
                    subtotal: Number(p.subtotal || price * quantity),
                    total: Number(p.total || price * quantity),
                    total_tax: total_tax,
                };
            });

            this.form = {
                customer_id: this.checkoutProps.form.customer_id,
                outlet_id: this.checkoutProps.form.outlet_id,
                subtotal: this.subtotal,
                discount: parseFloat(this.posCartDiscount),
                tax: this.totalTax,
                total: this.total,
                order_type: orderTypeEnum.POS,
                source: sourceEnum.POS,
                payment_method: paymentTypeEnum.CASH_ON_DELIVERY,
                order_date: this.checkoutProps.form.order_date,
                products: JSON.stringify(safeProducts), // ✅ FIX
            };

            this.$store
                .dispatch("posOrder/save", this.form)
                .then((orderResponse) => {
                    this.$store
                        .dispatch("posCart/resetCart")
                        .then((res) => {
                            this.discount = null;
                            this.loading.isActive = false;
                        })
                        .catch();
                    alertService.success(this.$t("message.pos_order"));
                    this.$store
                        .dispatch("posOrder/show", orderResponse.data.data.id)
                        .then((res) => {
                            this.order = res.data.data;
                            this.loading.isActive = false;
                        })
                        .catch((error) => {
                            this.loading.isActive = false;
                            alertService.error(error.response.data.message);
                        });
                    appService.modalShow("#posReceiptModal");
                })
                .catch((err) => {
                    this.loading.isActive = false;
                    if (typeof err.response.data.errors === "object") {
                        _.forEach(err.response.data.errors, (error) => {
                            alertService.error(error[0]);
                        });
                    }
                });
        },
        totalProducts: function () {
            if (this.carts.length > 0) {
                let totalProduct = 0;
                this.carts.forEach((cart) => {
                    totalProduct += cart.quantity;
                });
                return totalProduct;
            }
        },
    },
    watch: {
        "checkoutProps.form.outlet_id"(outletId) {
            if (!outletId) return;

            const outlet = this.outlets.find((o) => o.id === outletId);

            if (outlet) {
                this.$store.dispatch("frontendCart/outletAddress", outlet);
            }
        },
    },
};
</script>
