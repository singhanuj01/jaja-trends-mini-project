<template>
    <LoadingComponent :props="loading" />
    <SmSidebarModalCreateComponent :props="addButton" />

    <div id="sidebar" class="drawer">
        <div class="drawer-header">
            <h3 class="drawer-title">{{ $t("menu.products") }}</h3>
            <button
                class="fa-solid fa-xmark close-btn text-4xl text-gray-800 shadow-lg shadow-gray-700/70 p-2 rounded-full hover:bg-gray-100 transition"
                @click="reset"></button>
        </div>
        <div class="drawer-body">
            <form @submit.prevent="save">
                <div class="form-row">
                    <div class="form-col-12 sm:form-col-6">
                        <label for="name" class="db-field-title required">{{
                            $t("label.name")
                            }}</label>
                        <input v-model="props.form.name" v-bind:class="errors.name ? 'invalid' : ''" type="text"
                            id="name" class="db-field-control" />
                        <small class="db-field-alert" v-if="errors.name">{{
                            errors.name[0]
                            }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="sku" class="db-field-title required">{{
                            $t("label.sku")
                            }}</label>
                        <div class="db-group-field">
                            <input v-model="props.form.sku" v-bind:class="errors.sku ? 'invalid' : ''" type="text"
                                id="sku" />
                            <!--  <button
                                type="button"
                                @click="getSku"
                                class="lab lab-fill-shuffle"
                            ></button> -->
                        </div>
                        <small class="db-field-alert" v-if="errors.sku">{{
                            errors.sku[0]
                            }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="product_category_id" class="db-field-title required">
                            {{ $t("label.category") }}
                        </label>
                        <vue-select class="db-field-control f-b-custom-select" v-model="props.form.product_category_id"
                            :options="mainCategories" label-by="name" value-by="id" :closeOnSelect="true"
                            :searchable="true" :clearOnClose="true" placeholder="--" search-placeholder="--" />
                        <small class="db-field-alert" v-if="errors.product_category_id">
                            {{ errors.product_category_id[0] }}
                        </small>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">
                            Sub Category
                        </label>

                        <vue-select class="db-field-control f-b-custom-select"
                            v-model="props.form.product_subcategory_id" :options="subCategories" label-by="name"
                            value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                            search-placeholder="--" />
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="barcode_id" class="db-field-title required">{{ $t("label.barcode") }}</label>
                        <vue-select class="db-field-control f-b-custom-select" id="barcode_id"
                            v-bind:class="errors.barcode_id ? 'invalid' : ''" v-model="props.form.barcode_id"
                            :options="barcodes" label-by="name" value-by="id" :closeOnSelect="true" :searchable="true"
                            :clearOnClose="true" placeholder="--" search-placeholder="--" />
                        <small class="db-field-alert" v-if="errors.barcode_id">
                            {{ errors.barcode_id[0] }}
                        </small>
                    </div>

                   <!-- <div class="form-col-12 sm:form-col-6">
                        <label for="buying_price" class="db-field-title required">{{ $t("label.buying_price") }}</label>
                        <input v-on:keypress="floatNumber($event)" v-model="props.form.buying_price"
                            v-bind:class="errors.buying_price ? 'invalid' : ''" type="text" id="buying_price"
                            class="db-field-control" />
                        <small class="db-field-alert" v-if="errors.buying_price">{{ errors.buying_price[0] }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="selling_price" class="db-field-title required">
                            {{ $t("label.selling_price") }}
                        </label>
                        <input v-on:keypress="floatNumber($event)" v-model="props.form.selling_price"
                            v-bind:class="errors.selling_price ? 'invalid' : ''" type="text" id="selling_price"
                            class="db-field-control" />
                        <small class="db-field-alert" v-if="errors.selling_price">{{ errors.selling_price[0] }}</small>
                    </div> -->

                    <div class="form-col-12 sm:form-col-6">
                        <label for="tax_id" class="db-field-title required">{{
                            $t("label.tax")
                            }}</label>
                        <vue-select ref="tax_id" class="db-field-control f-b-custom-select" id="tax_id"
                            v-bind:class="errors.tax_id ? 'invalid' : ''" v-model="props.form.tax_id" :options="taxes"
                            label-by="name" value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true"
                            placeholder="--" search-placeholder="--" :multiple="true" />
                        <small class="db-field-alert" v-if="errors.tax_id">{{
                            errors.tax_id[0]
                            }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="product_brand_id" class="db-field-title required">{{
                            $t("label.brand")
                            }}</label>
                        <vue-select class="db-field-control f-b-custom-select" id="product_brand_id" v-bind:class="errors.product_brand_id ? 'invalid' : ''
                            " v-model="props.form.product_brand_id" :options="productBrands" label-by="name"
                            value-by="id" :closeOnSelect="true" :searchable="true" :clearOnClose="true" placeholder="--"
                            search-placeholder="--" />
                        <small class="db-field-alert" v-if="errors.product_brand_id">
                            {{ errors.product_brand_id[0] }}
                        </small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">{{
                            $t("label.status")
                            }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.status" id="active"
                                        :value="enums.statusEnum.ACTIVE" class="custom-radio-field" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="active" class="db-field-label">{{
                                    $t("label.active")
                                    }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" class="custom-radio-field" v-model="props.form.status"
                                        id="inactive" :value="enums.statusEnum.INACTIVE" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="inactive" class="db-field-label">{{
                                    $t("label.inactive")
                                    }}</label>
                            </div>
                        </div>
                    </div>

                    <!-- <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required" for="yes">{{
                            $t("label.can_purchasable")
                        }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.can_purchasable" id="yes"
                                        :value="enums.askEnum.YES" class="custom-radio-field" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="yes" class="db-field-label">{{
                                    $t("label.yes")
                                }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" class="custom-radio-field" v-model="props.form.can_purchasable"
                                        id="no" :value="enums.askEnum.NO" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="no" class="db-field-label">{{
                                    $t("label.no")
                                }}</label>
                            </div>
                        </div>
                    </div> -->

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required" for="enable">{{
                            $t("label.show_stock_out")
                            }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.show_stock_out" id="enable"
                                        :value="enums.activityEnum.ENABLE" class="custom-radio-field" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="enable" class="db-field-label">{{
                                    $t("label.enable")
                                    }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" class="custom-radio-field" v-model="props.form.show_stock_out"
                                        id="disable" :value="enums.activityEnum.DISABLE" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="disable" class="db-field-label">{{
                                    $t("label.disable")
                                    }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required" for="refundableYes">{{ $t("label.refundable") }}</label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.refundable" id="refundableYes"
                                        :value="enums.askEnum.YES" class="custom-radio-field" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="refundableYes" class="db-field-label">{{ $t("label.yes") }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" class="custom-radio-field" v-model="props.form.refundable"
                                        id="refundableNo" :value="enums.askEnum.NO" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="refundableNo" class="db-field-label">{{ $t("label.no") }}</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="maximum_purchase_quantity" class="db-field-title required">
                            {{ $t("label.maximum_purchase_quantity") }}
                        </label>
                        <input v-on:keypress="onlyNumber($event)" v-model="props.form.maximum_purchase_quantity"
                            v-bind:class="errors.maximum_purchase_quantity
                                ? 'invalid'
                                : ''
                                " type="text" id="maximum_purchase_quantity" class="db-field-control" />
                        <small class="db-field-alert" v-if="errors.maximum_purchase_quantity">
                            {{ errors.maximum_purchase_quantity[0] }}
                        </small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="low_stock_quantity_warning" class="db-field-title required">
                            {{ $t("label.low_stock_quantity_warning") }}
                        </label>
                        <input v-on:keypress="onlyNumber($event)" v-model="props.form.low_stock_quantity_warning"
                            v-bind:class="errors.low_stock_quantity_warning
                                ? 'invalid'
                                : ''
                                " type="text" id="low_stock_quantity_warning" class="db-field-control" />
                        <small class="db-field-alert" v-if="errors.low_stock_quantity_warning">
                            {{ errors.low_stock_quantity_warning[0] }}
                        </small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="unit" class="db-field-title required">{{
                            $t("label.unit")
                            }}</label>
                        <vue-select class="db-field-control f-b-custom-select" id="unit_id"
                            v-bind:class="errors.unit_id ? 'invalid' : ''" v-model="props.form.unit_id" :options="units"
                            label-by="name_code" value-by="id" :closeOnSelect="true" :searchable="true"
                            :clearOnClose="true" placeholder="--" search-placeholder="--" />
                        <small class="db-field-alert" v-if="errors.unit_id">
                            {{ errors.unit_id[0] }}
                        </small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="weight" class="db-field-title required">
                            {{ $t("label.weight") }}
                        </label>
                        <input v-model="props.form.weight" v-bind:class="errors.weight ? 'invalid' : ''" type="text"
                            id="weight" class="db-field-control" />
                        <small class="db-field-alert" v-if="errors.weight">
                            {{ errors.weight[0] }}
                        </small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="tags" class="db-field-title required">{{
                            $t("label.tags")
                            }}</label>
                        <div>
                            <vue-tags-input id="tags" v-bind:class="errors.tags ? 'invalid-tag' : ''" placeholder=""
                                v-model="tag" :tags="props.form.convertTags" @tags-changed="
                                    (newTags) =>
                                        (props.form.convertTags = newTags)
                                " />
                        </div>
                        <small class="db-field-alert" v-if="errors.tags">{{
                            errors.tags[0]
                            }}</small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label for="hsncode" class="db-field-title required">
                            {{ $t("label.hsncode") }}
                        </label>
                        <input v-model="props.form.hsncode" v-bind:class="errors.hsncode ? 'invalid' : ''" type="text"
                            id="hsncode" class="db-field-control" />
                        <small class="db-field-alert" v-if="errors.hsncode">
                            {{ errors.hsncode[0] }}
                        </small>
                    </div>

                    <!-- <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required" for="yes">
                            SHOW IN POS
                        </label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.product_type" id="yes"
                                        :value="enums.askEnum.YES" class="custom-radio-field" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="yes" class="db-field-label">{{
                                    $t("label.yes")
                                }}</label>
                            </div>
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" class="custom-radio-field" v-model="props.form.product_type"
                                        id="no" :value="enums.askEnum.NO" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="no" class="db-field-label">{{
                                    $t("label.no")
                                }}</label>
                            </div>

                        </div>
                    </div> -->
                    <!-- <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">
                            SHOW IN ONLINE
                        </label>
                        <div class="db-field-radio-group">
                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.show_in_online" id="online_yes"
                                        :value="enums.askEnum.YES" class="custom-radio-field" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="online_yes" class="db-field-label">
                                    {{ $t("label.yes") }}
                                </label>
                            </div>

                            <div class="db-field-radio">
                                <div class="custom-radio">
                                    <input type="radio" v-model="props.form.show_in_online" id="online_no"
                                        :value="enums.askEnum.NO" class="custom-radio-field" />
                                    <span class="custom-radio-span"></span>
                                </div>
                                <label for="online_no" class="db-field-label">
                                    {{ $t("label.no") }}
                                </label>
                            </div>
                        </div>
                    </div> -->

                    <div class="form-col-12">
                        <label for="description" class="db-field-title required">{{
                            $t("label.description")
                            }}</label>
                        <div :class="errors.description
                            ? 'invalid textarea-error-box-style'
                            : ''
                            ">
                            <quill-editor id="description" v-model:value="props.form.description"
                                class="!h-40 textarea-border-radius" />
                        </div>
                        <small class="db-field-alert" v-if="errors.description">
                            {{ errors.description[0] }}
                        </small>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Color</label>
                        <select v-model="props.form.color" class="db-field-control">
                            <option disabled value="">Select Color</option>
                            <option>White</option>
                            <option>Black</option>
                            <option>Blue</option>
                            <option>Red</option>
                            <option>Green</option>
                            <option>Yellow</option>
                            <option>Brown</option>
                            <option>Grey</option>
                            <option>Pink</option>
                            <option>Purple</option>
                            <option>Orange</option>
                            <option>Beige</option>
                            <option>Maroon</option>
                            <option>Navy</option>
                            <option>Olive</option>
                            <option>Gold</option>
                            <option>Silver</option>
                            <option>Multicolor</option>
                            <option>dark gray</option>
                            <option>Deep blue</option>
                            <option>Khaki</option>
                            <option>Mint green</option>
                            <option>Dark chocolate</option>
                            <option>Light gray</option>
                            <option>ice</option>
                            <option>Tint blue</option>
                            <option>Charcoal black</option>
                            <option>Charcoal blue</option>
                        </select>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Fabric</label>
                        <select v-model="props.form.fabric" class="db-field-control">
                            <option disabled value="">Select Fabric</option>
                            <option>Acrylic</option>
                            <option>Chiffon</option>
                            <option>Cotton</option>
                            <option>Cotton Blend</option>
                            <option>Cotton Linen</option>
                            <option>Crepe</option>
                            <option>Denim</option>
                            <option>Elastane</option>
                            <option>Georgette</option>
                            <option>Jacquard</option>
                            <option>Khadi Cotton</option>
                            <option>Lace</option>
                            <option>Leather</option>
                            <option>Linen</option>
                            <option>Lycra</option>
                            <option>Modal</option>
                            <option>Net</option>
                            <option>Nylon</option>
                            <option>Polyester</option>
                            <option>Satin</option>
                            <option>Silk</option>
                            <option>Spandex</option>
                            <option>Viscose Rayon</option>
                        </select>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Fit / Shape</label>
                        <select v-model="props.form.fit_shape" class="db-field-control">
                            <option disabled value="">Select Fit / Shape</option>
                            <option>Baggy</option>
                            <option>Bell Bottom</option>
                            <option>Boyfriend</option>
                            <option>Cargo</option>
                            <option>Fitted</option>
                            <option>Flared</option>
                            <option>Harem Jeans</option>
                            <option>Jogger</option>
                            <option>Loose</option>
                            <option>Mom Fit</option>
                            <option>Parallel</option>
                            <option>Regular</option>
                            <option>Skinny</option>
                            <option>Slim</option>
                            <option>Straight</option>
                            <option>Tapered</option>
                        </select>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Generic Name</label>
                        <select v-model="props.form.generic_name" class="db-field-control">
                            <option disabled value="">Select Generic Name</option>
                            <option>Accessories</option>
                            <option>Bottom wear</option>
                            <option>Garment</option>
                            <option>Jeans</option>
                            <option>Others</option>
                            <option>Sportswear</option>
                            <option>Topwear</option>
                            <option>Undergarment</option>
                        </select>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Length</label>
                        <select v-model="props.form.length" class="db-field-control">
                            <option disabled value="">Select Length</option>
                            <option>Cropped</option>
                            <option>Regular</option>
                        </select>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Net Quantity (N)</label>
                        <select v-model="props.form.net_quantity" class="db-field-control">
                            <option disabled value="">Select Quantity</option>
                            <option>1</option>
                            <option>2</option>
                            <option>3</option>
                            <option>4</option>
                            <option>5</option>
                        </select>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Stretch</label>
                        <select v-model="props.form.stretch" class="db-field-control">
                            <option disabled value="">Select Stretch</option>
                            <option>Non-Stretchable</option>
                            <option>Stretchable</option>
                        </select>
                    </div>

                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Waist Rise</label>
                        <select v-model="props.form.waist_rise" class="db-field-control">
                            <option disabled value="">Select Waist Rise</option>
                            <option>High Rise</option>
                            <option>Low Rise</option>
                            <option>Mid Rise</option>
                        </select>
                    </div>
                    <div class="form-col-12 sm:form-col-6">
                        <label class="db-field-title required">Manufacturer Name</label>
                        <input type="text" v-model="props.form.manufacturer_name" class="db-field-control"
                            placeholder="Enter Manufacturer Name" />
                    </div>

                    <div class="col-12">
                        <div class="flex flex-wrap gap-3 mt-4">
                            <button type="submit" class="db-btn py-2 text-white bg-primary">
                                <i class="lab lab-fill-save"></i>
                                <span>{{ $t("label.save") }}</span>
                            </button>
                            <button type="button" class="modal-btn-outline modal-close" @click="reset">
                                <i class="lab lab-fill-close-circle"></i>
                                <span>{{ $t("button.close") }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
<script>
import SmSidebarModalCreateComponent from "../components/buttons/SmSidebarModalCreateComponent";
import LoadingComponent from "../components/LoadingComponent";
import askEnum from "../../../enums/modules/askEnum";
import statusEnum from "../../../enums/modules/statusEnum";
import activityEnum from "../../../enums/modules/activityEnum";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";
import VueTagsInput from "@sipec/vue3-tags-input";
import { quillEditor } from "vue3-quill";

export default {
    name: "ProductCreateComponent",
    components: {
        SmSidebarModalCreateComponent,
        LoadingComponent,
        quillEditor,
        VueTagsInput,
    },
    props: ["props"],
    data() {
        return {
            tag: "",
            loading: {
                isActive: false,
            },
            addButton: {
                title: this.$t("button.add_product"),
            },
            enums: {
                statusEnum: statusEnum,
                askEnum: askEnum,
                activityEnum: activityEnum,
                statusEnumArray: {
                    [statusEnum.ACTIVE]: this.$t("label.active"),
                    [statusEnum.INACTIVE]: this.$t("label.inactive"),
                },
                askEnumArray: {
                    [askEnum.YES]: this.$t("label.yes"),
                    [askEnum.NO]: this.$t("label.no"),
                },
                activityEnumArray: {
                    [activityEnum.ENABLE]: this.$t("label.enable"),
                    [activityEnum.DISABLE]: this.$t("label.disable"),
                },
            },
            errors: {},
            productCategories: [],
            units: [],
            productBrands: [],
            taxes: [],
            barcodes: [],
        };
    },
    mounted() {
        this.loading.isActive = true;
        this.getSku();

        this.$store
            .dispatch("productCategory/lists", {
                order_column: "id",
                order_type: "asc",
            })
            .then((res) => {
                this.productCategories = res.data.data;
            })
            .catch((error) => {
                this.loading.isActive = false;
            });

        this.loading.isActive = true;
        this.$store
            .dispatch("productBrand/lists", {
                order_column: "id",
                order_type: "asc",
            })
            .then((res) => {
                this.productBrands = res.data.data;
                this.loading.isActive = false;
            })
            .catch((error) => {
                this.loading.isActive = false;
            });

        this.loading.isActive = true;
        this.$store
            .dispatch("unit/lists", {
                order_column: "id",
                order_type: "asc",
            })
            .then((res) => {
                this.units = res.data.data;
                this.loading.isActive = false;
            })
            .catch((error) => {
                this.loading.isActive = false;
            });

        this.loading.isActive = true;
        this.$store
            .dispatch("tax/lists", {
                order_column: "id",
                order_type: "asc",
            })
            .then((res) => {
                this.taxes = res.data.data;
                this.loading.isActive = false;
            })
            .catch((error) => {
                this.loading.isActive = false;
            });

        this.loading.isActive = true;
        this.$store
            .dispatch("barcode/lists", {
                order_column: "id",
                order_type: "asc",
            })
            .then((res) => {
                this.barcodes = res.data.data;
                this.loading.isActive = false;
            })
            .catch((error) => {
                this.loading.isActive = false;
            });
    },
    computed: {
        mainCategories() {
            return this.productCategories.filter(cat => !cat.parent_id);
        },

        subCategories() {
            return this.productCategories.filter(
                cat => cat.parent_id === this.props.form.product_category_id
            );
        }
    },
    watch: {
        'props.form.product_category_id'(newVal) {
            this.props.form.product_subcategory_id = null;
        }
    },

    methods: {
        floatNumber(e) {
            return appService.floatNumber(e);
        },
        onlyNumber(e) {
            return appService.onlyNumber(e);
        },
        reset: function () {
            appService.sideDrawerHide();
            this.$store.dispatch("product/reset").then().catch();
            this.errors = {};
            this.$props.props.form = {
                name: "",
                sku: "",
                hsncode: "",
                product_category_id: null,
                product_subcategory_id: null,
                barcode_id: null,
                buying_price: "",
                selling_price: "",
                tax_id: [],
                product_brand_id: null,
                status: statusEnum.ACTIVE,
                // can_purchasable: askEnum.YES,
                // product_type: askEnum.YES,
                show_in_online: askEnum.YES,
                show_stock_out: activityEnum.ENABLE,
                refundable: askEnum.NO,
                maximum_purchase_quantity: "",
                low_stock_quantity_warning: "",
                unit_id: null,
                weight: "",
                tags: "",
                convertTags: [],
                description: "",
                color: "",
                fabric: "",
                fit_shape: "",
                generic_name: "",
                length: "",
                net_quantity: "",
                stretch: "",
                waist_rise: "",
                manufacturer_name: "",
            };
            this.getSku();
        },
        getSku: function () {
            this.$store
                .dispatch("product/getSku")
                .then((res) => {
                    this.$props.props.form.sku = res.data.data.product_sku;
                    this.loading.isActive = false;
                })
                .catch((err) => {
                    this.loading.isActive = false;
                });
        },
        generateDescription() {
            const description = `
        <h3><strong>Key Features</strong></h3>
        <ul>
            ${this.props.form.color ? `<li><strong>Color:</strong> ${this.props.form.color}</li>` : ''}
            ${this.props.form.fabric ? `<li><strong>Fabric:</strong> ${this.props.form.fabric}</li>` : ''}
            ${this.props.form.fit_shape ? `<li><strong>Fit / Shape:</strong> ${this.props.form.fit_shape}</li>` : ''}
            ${this.props.form.generic_name ? `<li><strong>Generic Name:</strong> ${this.props.form.generic_name}</li>` : ''}
            ${this.props.form.length ? `<li><strong>Length:</strong> ${this.props.form.length}</li>` : ''}
            ${this.props.form.net_quantity ? `<li><strong>Net Quantity:</strong> ${this.props.form.net_quantity}</li>` : ''}
            ${this.props.form.stretch ? `<li><strong>Stretch:</strong> ${this.props.form.stretch}</li>` : ''}
            ${this.props.form.waist_rise ? `<li><strong>Waist Rise:</strong> ${this.props.form.waist_rise}</li>` : ''}
            ${this.props.form.manufacturer_name ? `<li><strong>Manufacturer Name:</strong> ${this.props.form.manufacturer_name}</li>` : ''}
        </ul>
        </ul>
    `;

            this.props.form.description = description;
        },
        save: function () {
            try {
                this.generateDescription();
                this.props.form.tags = JSON.stringify(
                    this.props.form.convertTags
                );
                const tempId = this.$store.getters["product/temp"].temp_id;
                this.loading.isActive = true;
                this.$store
                    .dispatch("product/save", this.props)
                    .then((res) => {
                        appService.sideDrawerHide();
                        this.loading.isActive = false;
                        alertService.successFlip(
                            tempId === null ? 0 : 1,
                            this.$t("menu.products")
                        );
                        this.props.form = {
                            name: "",
                            sku: "",
                            hsncode: "",
                            product_category_id: null,
                            product_subcategory_id: null,
                            barcode_id: null,
                            buying_price: "",
                            selling_price: "",
                            tax_id: [],
                            product_brand_id: null,
                            status: statusEnum.ACTIVE,
                            // can_purchasable: askEnum.YES,
                            // product_type: askEnum.YES,
                            show_in_online: askEnum.YES,
                            show_stock_out: activityEnum.ENABLE,
                            refundable: askEnum.NO,
                            maximum_purchase_quantity: "",
                            low_stock_quantity_warning: "",
                            unit_id: null,
                            weight: "",
                            tags: "",
                            convertTags: [],
                            description: "",
                            color: "",
                            fabric: "",
                            fit_shape: "",
                            generic_name: "",
                            length: "",
                            net_quantity: "",
                            stretch: "",
                            waist_rise: "",
                            manufacturer_name: "",
                        };
                        this.getSku();
                        this.errors = {};
                    })
                    .catch((err) => {
                        this.loading.isActive = false;
                        this.errors = err.response.data.errors;
                    });
            } catch (err) {
                this.loading.isActive = false;
            }
        },
    },
};
</script>
