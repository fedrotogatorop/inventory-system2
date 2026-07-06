@extends('layouts.app')

@section('content')
<div x-data="scannerApp()" x-init="initScanner()" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Scanner Section -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-6 border-b border-slate-200 bg-slate-50 flex justify-between items-center">
            <h2 class="text-xl font-bold text-slate-800">Barcode Scanner</h2>
            <div class="flex gap-2">
                <button @click="toggleCamera()" class="px-4 py-2 bg-indigo-100 text-indigo-700 rounded-lg font-medium hover:bg-indigo-200 transition-colors flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span x-text="isCameraActive ? 'Stop Camera' : 'Start Camera'"></span>
                </button>
            </div>
        </div>
        
        <div class="p-6">
            <!-- Camera Viewfinder -->
            <div x-show="isCameraActive" class="mb-6 rounded-xl overflow-hidden bg-black border-4 border-slate-100 shadow-inner relative max-w-lg mx-auto">
                <div id="reader" width="100%"></div>
            </div>

            <!-- Manual Input Form -->
            <form @submit.prevent="submitScan" class="max-w-lg mx-auto">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Action</label>
                    <select x-model="action" class="w-full rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-3 bg-slate-50 border">
                        <option value="scanned">Scan Only (No Stock Change)</option>
                        <option value="shipped">Ship (Decrement Stock)</option>
                        <option value="received">Receive (Increment Stock)</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-2">Manual Entry / USB Scanner</label>
                    <div class="flex gap-2">
                        <input type="text" x-model="barcode" x-ref="barcodeInput" placeholder="Scan or enter barcode..." 
                            class="flex-1 rounded-lg border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 p-3 border" autofocus>
                        <button type="submit" class="bg-indigo-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-indigo-700 shadow-sm transition-colors">
                            Submit
                        </button>
                    </div>
                </div>
            </form>

            <!-- Alerts -->
            <div x-show="alert.show" x-transition class="mt-6 p-4 rounded-lg flex items-center" 
                :class="alert.type === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200'">
                <div class="mr-3">
                    <svg x-show="alert.type === 'success'" class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    <svg x-show="alert.type === 'error'" class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </div>
                <div x-text="alert.message" class="font-medium"></div>
            </div>
        </div>
    </div>

    <!-- Recent Scans Sidebar -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
        <div class="p-6 border-b border-slate-200 bg-slate-50">
            <h2 class="text-xl font-bold text-slate-800">Recent Activity</h2>
        </div>
        <div class="p-6 flex-grow overflow-y-auto max-h-[600px]">
            <template x-if="recentScans.length === 0">
                <div class="text-center text-slate-500 py-8">
                    No recent activity to show.
                </div>
            </template>
            <ul class="space-y-4">
                <template x-for="scan in recentScans" :key="scan.id">
                    <li class="p-4 rounded-xl border border-slate-100 flex justify-between items-center transition-all hover:shadow-md"
                        :class="scan.status === 'Shipped' ? 'bg-orange-50/50' : (scan.status === 'Received' ? 'bg-blue-50/50' : 'bg-white')">
                        <div>
                            <div class="font-bold text-slate-800" x-text="scan.product.name"></div>
                            <div class="text-xs text-slate-500 mt-1" x-text="'SKU: ' + scan.product.sku + ' | Barcode: ' + scan.product.barcode"></div>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold"
                                :class="scan.status === 'Shipped' ? 'bg-orange-100 text-orange-800' : (scan.status === 'Received' ? 'bg-blue-100 text-blue-800' : 'bg-slate-100 text-slate-800')"
                                x-text="scan.status"></span>
                            <div class="text-[10px] text-slate-400 mt-1" x-text="new Date(scan.created_at).toLocaleTimeString()"></div>
                        </div>
                    </li>
                </template>
            </ul>
        </div>
    </div>
</div>

<script>
function scannerApp() {
    return {
        barcode: '',
        action: 'scanned',
        isCameraActive: false,
        html5QrcodeScanner: null,
        isScanningRequest: false,
        recentScans: @json($shipments ?? []),
        alert: {
            show: false,
            type: 'success',
            message: ''
        },
        
        initScanner() {
            // Focus input on load
            setTimeout(() => this.$refs.barcodeInput.focus(), 100);
        },

        toggleCamera() {
            if (this.isCameraActive) {
                this.stopCamera();
            } else {
                this.startCamera();
            }
        },

        startCamera() {
            this.isCameraActive = true;
            this.$nextTick(() => {
                if (!this.html5QrcodeScanner) {
                    this.html5QrcodeScanner = new Html5Qrcode("reader");
                }
                
                const config = { fps: 10, qrbox: { width: 250, height: 150 } };
                
                this.html5QrcodeScanner.start(
                    { facingMode: "environment" }, 
                    config,
                    (decodedText, decodedResult) => {
                        if(this.barcode !== decodedText) {
                            this.barcode = decodedText;
                            this.submitScan();
                        }
                    },
                    (errorMessage) => {
                        // ignore background scanning errors
                    }
                ).catch((err) => {
                    this.showAlert('error', 'Could not start camera: ' + err);
                    this.isCameraActive = false;
                });
            });
        },

        stopCamera() {
            if (this.html5QrcodeScanner && this.isCameraActive) {
                this.html5QrcodeScanner.stop().then(() => {
                    this.isCameraActive = false;
                }).catch(err => {
                    console.error("Failed to stop scanner.", err);
                });
            } else {
                this.isCameraActive = false;
            }
        },

        async submitScan() {
            if (!this.barcode || this.isScanningRequest) return;
            
            this.isScanningRequest = true;
            const currentBarcode = this.barcode;
            
            try {
                const response = await fetch('/inventory/scan', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        barcode: currentBarcode,
                        action: this.action
                    })
                });

                const data = await response.json();
                
                if (response.ok && data.success) {
                    this.showAlert('success', data.message);
                    // Add to recent scans list
                    if(data.shipment && data.product) {
                        data.shipment.product = data.product;
                        this.recentScans.unshift(data.shipment);
                        // keep only last 10
                        if (this.recentScans.length > 10) this.recentScans.pop();
                    }
                } else {
                    this.showAlert('error', data.message || 'Error processing scan.');
                }
            } catch (error) {
                this.showAlert('error', 'Network error occurred.');
            } finally {
                this.isScanningRequest = false;
                this.barcode = '';
                this.$refs.barcodeInput.focus();
            }
        },

        showAlert(type, message) {
            this.alert = { show: true, type, message };
            setTimeout(() => {
                this.alert.show = false;
            }, 3000);
        }
    }
}
</script>
@endsection
