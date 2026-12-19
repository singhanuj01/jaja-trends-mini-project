<template>
    <LoadingComponent :props="loading" />
    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header border-none">
                <h3 class="db-card-title">Goods Return</h3>
                <div class="db-card-filter">
                    <router-link :to="{ name: 'admin.purchase.list' }" class="db-btn h-[37px] text-white bg-gray-600">
                        <span>{{ $t("label.purchases") }}</span>
                    </router-link>
                </div>
            </div>

            <form class="p-4 sm:p-5 border-b" @submit.prevent="save">
                <div class="row">
                    <div class="col-12 sm:col-6 md:col-4">
                        <label class="db-field-title required">{{ $t("label.supplier") }}</label>
                        <vue-select class="db-field-control" v-model="form.supplier_id" :options="suppliers"
                            label-by="name" value-by="id" placeholder="--" @update:modelValue="updateReturnCost" />
                        <small class="db-field-alert" v-if="errors.supplier_id">{{ errors.supplier_id[0] }}</small>
                    </div>
                    <div class="col-12 sm:col-6 md:col-4">
                        <label class="db-field-title required">{{ $t("label.product") }}</label>
                        <vue-select class="db-field-control" v-model="form.product_id" :options="products"
                            label-by="name" value-by="id" placeholder="--" @update:modelValue="selectProduct" />
                        <small class="db-field-alert" v-if="errors.product_id">{{ errors.product_id[0] }}</small>
                    </div>
                    <div class="col-12 sm:col-6 md:col-4">
                        <label class="db-field-title">Variation</label>
                        <vue-select class="db-field-control" v-model="form.variation_id" :options="variations"
                            label-by="name" value-by="id" placeholder="--" @update:modelValue="selectVariation" />
                    </div>
                    <div class="col-12 sm:col-6 md:col-4">
                        <label class="db-field-title required">{{ $t("label.date") }}</label>
                        <input type="datetime-local" class="db-field-control" v-model="form.date" />
                        <small class="db-field-alert" v-if="errors.date">{{ errors.date[0] }}</small>
                    </div>
                    <div class="col-12 sm:col-6 md:col-4">
                        <label class="db-field-title required">Quantity</label>
                        <input type="number" min="1" class="db-field-control" v-model="form.quantity" />
                        <small class="db-field-alert" v-if="errors.quantity">{{ errors.quantity[0] }}</small>
                    </div>
                    <div class="col-12 sm:col-6 md:col-4">
                        <label class="db-field-title required">Final Unit Cost</label>
                        <input type="number" min="0" step="0.01" class="db-field-control" v-model="form.price" readonly />
                        <small class="db-field-alert" v-if="errors.price">{{ errors.price[0] }}</small>
                    </div>
                    <div class="col-12 sm:col-6 md:col-4">
                        <label class="db-field-title">CN No</label>
                        <input type="text" class="db-field-control" v-model="form.cn_no" />
                    </div>
                    <div class="col-12 sm:col-6 md:col-4">
                        <label class="db-field-title">Amount</label>
                        <input type="text" class="db-field-control" :value="amount" readonly />
                    </div>
                    <div class="col-12">
                        <label class="db-field-title">Note</label>
                        <textarea class="db-field-control" v-model="form.note"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="flex flex-wrap gap-3 mt-4">
                            <button class="db-btn py-2 text-white bg-primary">
                                <span>{{ editId ? $t("button.update") : $t("button.save") }}</span>
                            </button>
                            <button type="button" class="db-btn py-2 text-white bg-gray-600" @click="reset">
                                <span>{{ $t("button.clear") }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <div class="db-table-responsive">
                <table class="db-table stripe">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">{{ $t("label.date") }}</th>
                            <th class="db-table-head-th">{{ $t("label.supplier") }}</th>
                            <th class="db-table-head-th">{{ $t("label.product") }}</th>
                            <th class="db-table-head-th">Variation</th>
                            <th class="db-table-head-th">Qty</th>
                            <th class="db-table-head-th">Amount</th>
                            <th class="db-table-head-th">DN No</th>
                            <th class="db-table-head-th">CN No</th>
                            <th class="db-table-head-th">{{ $t("label.action") }}</th>
                        </tr>
                    </thead>
                    <tbody class="db-table-body" v-if="goodsReturns.length">
                        <tr class="db-table-body-tr" v-for="item in goodsReturns" :key="item.id">
                            <td class="db-table-body-td">{{ item.converted_date }}</td>
                            <td class="db-table-body-td">{{ item.supplier?.name }}</td>
                            <td class="db-table-body-td">{{ item.product_name }}</td>
                            <td class="db-table-body-td">{{ item.variation_names || '-' }}</td>
                            <td class="db-table-body-td">{{ item.quantity }}</td>
                            <td class="db-table-body-td">{{ formatAmount(item.amount) }}</td>
                            <td class="db-table-body-td">{{ item.dn_no }}</td>
                            <td class="db-table-body-td">{{ item.cn_no || '' }}</td>
                            <td class="db-table-body-td">
                                <SmIconEditComponent @click="edit(item)" />
                            </td>
                        </tr>
                    </tbody>
                    <tbody v-else>
                        <tr>
                            <td colspan="9" class="text-center">No data found</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script>
import LoadingComponent from "../components/LoadingComponent";
import SmIconEditComponent from "../components/buttons/SmIconEditComponent";
import alertService from "../../../services/alertService";

export default {
    name: "PurchaseGoodsReturnComponent",
    components: {
        LoadingComponent,
        SmIconEditComponent,
    },
    data() {
        return {
            loading: { isActive: false },
            editId: null,
            variations: [],
            errors: {},
            form: {
                supplier_id: null,
                product_id: null,
                variation_id: null,
                variation_names: "",
                sku: "",
                date: "",
                price: "",
                unit_subtotal: 0,
                unit_tax: 0,
                quantity: 1,
                cn_no: "",
                note: "",
            },
        };
    },
    mounted() {
        this.reset();
        this.list();
        this.$store.dispatch("supplier/lists", { vuex: true });
        this.$store.dispatch("product/getPurchasableProduct");
    },
    computed: {
        suppliers() {
            return this.$store.getters["supplier/lists"];
        },
        products() {
            return this.$store.getters["product/purchasableList"];
        },
        goodsReturns() {
            return this.$store.getters["purchase/goodsReturns"];
        },
        amount() {
            return this.formatAmount(Number(this.form.quantity || 0) * Number(this.form.price || 0));
        },
    },
    methods: {
        list() {
            this.loading.isActive = true;
            this.$store.dispatch("purchase/goodsReturnLists", { paginate: 0 })
                .finally(() => {
                    this.loading.isActive = false;
                });
        },
        selectProduct(productId) {
            const product = this.products.find((item) => item.id === productId);
            this.form.variation_id = null;
            this.form.variation_names = "";
            this.form.sku = product?.sku || "";
            this.form.price = "";
            this.form.unit_subtotal = 0;
            this.form.unit_tax = 0;
            this.variations = [];

            if (!productId) return;

            return this.$store.dispatch("purchase/productVariations", productId).then((res) => {
                this.variations = res.data.data || [];
                this.updateReturnCost();
            });
        },
        selectVariation(variationId) {
            const variation = this.variations.find((item) => item.id === variationId);
            this.form.variation_names = variation?.name || "";
            this.form.sku = variation?.sku || this.form.sku;
            this.updateReturnCost();
        },
        updateReturnCost() {
            if (!this.form.supplier_id || !this.form.product_id) {
                return;
            }

            this.$store.dispatch("purchase/goodsReturnCost", {
                supplier_id: this.form.supplier_id,
                product_id: this.form.product_id,
                variation_id: this.form.variation_id,
            }).then((res) => {
                const cost = res.data.data || {};
                this.form.price = cost.unit_total || "";
                this.form.unit_subtotal = cost.unit_subtotal || 0;
                this.form.unit_tax = cost.unit_tax || 0;
            }).catch(() => {
                this.form.price = "";
                this.form.unit_subtotal = 0;
                this.form.unit_tax = 0;
            });
        },
        edit(item) {
            this.editId = item.id;
            this.form = {
                supplier_id: item.supplier_id,
                product_id: item.product_id,
                variation_id: null,
                variation_names: item.variation_names || "",
                sku: item.sku || "",
                date: this.inputDate(item.date),
                price: item.price,
                unit_subtotal: Number(item.subtotal || 0) / Number(item.quantity || 1),
                unit_tax: Number(item.tax || 0) / Number(item.quantity || 1),
                quantity: item.quantity,
                cn_no: item.cn_no || "",
                note: item.note || "",
            };
            this.selectProduct(item.product_id)?.then(() => {
                this.form.variation_id = item.variation_names ? item.item_id : null;
                this.form.variation_names = item.variation_names || "";
            });
        },
        inputDate(date) {
            if (!date) return new Date().toISOString().slice(0, 16);
            return new Date(date).toISOString().slice(0, 16);
        },
        save() {
            this.loading.isActive = true;
            this.errors = {};
            const action = this.editId ? "purchase/goodsReturnUpdate" : "purchase/goodsReturnSave";
            const payload = this.editId ? { id: this.editId, form: this.form } : this.form;

            this.$store.dispatch(action, payload).then(() => {
                this.loading.isActive = false;
                alertService.success(this.editId ? "Goods return updated" : "Goods return saved");
                this.reset();
                this.list();
            }).catch((err) => {
                this.loading.isActive = false;
                this.errors = err.response?.data?.errors || {};
                alertService.error(err.response?.data?.message || "Something went wrong");
            });
        },
        reset() {
            this.editId = null;
            this.errors = {};
            this.variations = [];
            this.form = {
                supplier_id: null,
                product_id: null,
                variation_id: null,
                variation_names: "",
                sku: "",
                date: new Date().toISOString().slice(0, 16),
                price: "",
                unit_subtotal: 0,
                unit_tax: 0,
                quantity: 1,
                cn_no: "",
                note: "",
            };
        },
        formatAmount(value) {
            return Number(value || 0).toFixed(2);
        },
    },
};
</script>
