
import PurchaseComponent from '../../components/admin/purchase/PurchaseComponent'
import PurchaseListComponent from '../../components/admin/purchase/PurchaseListComponent'
import PurchaseShowComponent from '../../components/admin/purchase/PurchaseShowComponent'
import PurchaseCreateAndEditComponent from '../../components/admin/purchase/PurchaseCreateAndEditComponent.vue'
import PurchaseListSupplierComponent from '../../components/admin/purchase/PurchaseListSupplierComponent.vue'
import PurchaseShowLedgerComponent from '../../components/admin/purchase/PurchaseShowLedgerComponent.vue'
import PurchaseGoodsReturnComponent from '../../components/admin/purchase/PurchaseGoodsReturnComponent.vue'

export default [
    {
        path:'/admin/purchase',
        component: PurchaseComponent,
        name: 'admin.purchase',
        redirect: {name: 'admin.purchase.list'},
        meta: {
            isFrontend:false,
            auth:true,
            permissionUrl: 'purchase',
            breadcrumb:'purchase'
        },
        children: [
            {
                path:'',
                component: PurchaseListComponent,
                name: 'admin.purchase.list',
                meta: {
                    isFrontend:false,
                    auth:true,
                    permissionUrl: 'purchase',
                    breadcrumb: ''
                }

            },
            {
                path: 'add',
                component: PurchaseCreateAndEditComponent,
                name: 'admin.purchase.create',
                meta: {
                    isFrontend:false,
                    auth:true,
                    permissionUrl: 'purchase_create',
                    breadcrumb: 'create'
                }
            },
            {
                path: 'suppliers',
                component: PurchaseListSupplierComponent,
                name: 'admin.purchase.suppliers',
                meta: {
                    isFrontend:false,
                    auth:true,
                    permissionUrl: 'purchase',
                    breadcrumb: 'suppliers'
                }
            },
            {
                path: 'showledger/:id',
                component: PurchaseShowLedgerComponent,
                name: 'admin.purchase.showledger',
                meta: {
                    isFrontend:false,
                    auth:true,
                    permissionUrl: 'purchase',
                    breadcrumb: 'view'
                }
            },
            {
                path: 'goods-return',
                component: PurchaseGoodsReturnComponent,
                name: 'admin.purchase.goods-return',
                meta: {
                    isFrontend:false,
                    auth:true,
                    permissionUrl: 'purchase',
                    breadcrumb: 'goods_return'
                }
            },
            {
                path: 'edit/:id',
                component: PurchaseCreateAndEditComponent,
                name: 'admin.purchase.edit',
                meta: {
                    isFrontend:false,
                    auth:true,
                    permissionUrl: 'purchase_edit',
                    breadcrumb: 'edit'
                }
            },
            {
                path: 'show/:id',
                component: PurchaseShowComponent,
                name: 'admin.purchase.show',
                meta: {
                    isFrontend:false,
                    auth:true,
                    permissionUrl: 'purchase_show',
                    breadcrumb: 'view'
                }
            }
        ]
    }
]
