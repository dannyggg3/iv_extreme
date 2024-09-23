<?php

namespace App\Http\Livewire;



use App\Models\ClientesModel;
use App\Models\SucursalesModel;
use App\Models\VentasModel;
use App\Models\VentasDetalleModel;
use App\Models\ProductosModel;
use App\Models\ProductoSucursalModel;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

use App\Models\EmpresaModel;

use Illuminate\Support\Facades\Storage;
use Dompdf\Dompdf;
use Dompdf\Options;
use Picqer\Barcode\BarcodeGeneratorPNG;
use Intervention\Image\ImageManagerStatic as Image;
use App\Mail\EnviarFactura;
use Illuminate\Support\Facades\Mail;

use App\Http\livewire\NuevaVenta;

class ListaVentas extends Component
{

    public function mount()
    {
        $this->rFiltros();
    }

    public $url;
    //filtros
    public $fBusqueda, $fEstado, $fFecha;

    public $ventaAnular;

    public $paginate = 10;


    public function render()
    {


        $this->url = asset('storage/xml/1600643306001/');
        $this->url = $this->url . "/";

        if (Auth::check()) {
            // Creamos la consulta base que incluye las relaciones necesarias.
            $query = VentasModel::with('estadoCv', 'sucursal', 'tipoVenta', 'pago', 'cliente', 'user');


            // Aplicamos los filtros según los valores de las propiedades del componente.
            if ($this->fBusqueda) {
                $query->where(function ($subquery) {
                    $subquery->where('factura', 'like', '%' . $this->fBusqueda . '%')
                        //busqueda por proveedor
                        ->orWhereHas('cliente', function ($query) {
                            $query->where('nombre', 'like', '%' . $this->fBusqueda . '%')
                                ->orWhere('documento', 'like', '%' . $this->fBusqueda . '%');
                        })->orWhereHas('sucursal', function ($query) {
                            $query->where('local', 'like', '%' . $this->fBusqueda . '%');
                        })->orWhereHas('estadoCV', function ($query) {
                            $query->where('estado', 'like', '%' . $this->fBusqueda . '%')
                                ->where('tipo', '=', 'VENTA');
                        });
                });
            }

            if ($this->fEstado !== '') {
                $query->where('estados_cv_id', $this->fEstado);
            }

            if ($this->fFecha !== '') {
                //where date
                $query->whereDate('fecha', $this->fFecha);
            }


            //order by is desc
            $query->orderBy('id', 'desc');

            // Paginamos el resultado de la consulta.
            $ventas = $query->paginate($this->paginate);

            // Pasamos los compras a la vista.
            return view('livewire.lista-ventas', [
                'ventas' => $ventas
            ]);
        } else {
            // Redirigimos al usuario a la página de inicio de sesión si no está autenticado.
            return redirect()->to('/login');
        }
    }

    public function rFiltros()
    {
        $this->fBusqueda = "";
        $this->fEstado = "";
        $this->fFecha = "";
    }


    public function regenerar($id)
    {

        $venta = VentasModel::find($id);
        //$this->generaXML($venta->id, $venta->factura, $venta->claveacceso);
        //message
        session()->flash('message', 'XML Regenerado.');
    }

    public function anular($id)
    {
        $this->ventaAnular = $id;
        $this->openModal();
    }

    public function openModal()
    {
        $this->emit('openModal');
    }
    public function closeModal()
    {
        $this->ventaAnular = 0;
        $this->emit('closeModal');
    }

    public function confirmaAnula()
    {

        $venta = VentasModel::where('id', $this->ventaAnular)->first();
        $detalle = VentasDetalleModel::with('productoSucursal')->where('ventas_id', $this->ventaAnular)->get();


        //anula la venta
        $venta->estados_cv_id = 5;
        $venta->save();

        //devuelve el stock
        foreach ($detalle as $key => $value) {
            $id = $value->productoSucursal->productos_id;
            $ps = ProductoSucursalModel::where('productos_id', $id)->where('sucursales_id', $venta->sucursales_id)->first();
            $cantidad = $value->cantidad;
            $ps->cantidad = $ps->cantidad + $cantidad;
            $ps->save();
        }

        //mesaage
        session()->flash('message', 'Venta anulada correctamente.');
        $this->closeModal();
    }







    //###############################FACTURACION ELECTRONICA#############################################




}
