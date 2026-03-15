<?php

    declare(strict_types = 1);

    namespace Application\Controller;

    use Application\Core\Controller;
    use Application\model\classes\Query;
    use Application\model\classes\Validate;

    class LoginController extends Controller
    {        
        public function __construct( 
            private Validate $validate,           
            private Query $query    
        )
        {

        }

        public function index(): void
        {                   
            $twig_variables = [
                'menus'  => $this->showNavLinks(),
                'active' => 'login', 
            ];
            
            if($_SERVER['REQUEST_METHOD'] === 'POST') {
                // Get values from login form
                $fields = [
                    'email'     =>  $this->validate->validate_email(strtolower($_POST['email'])) ? $this->validate->test_input(strtolower($_POST['email'])) : "",
                    'password'  =>  $this->validate->test_input($_POST['password']) ?? "",
                ];

                // Validate form                    
                if($this->validate->validate_form($fields)) {
                    if(!isset($_SESSION['id_user'])) {
                        // Test user to do login                                                                                                                                                                  
                        if($result = $this->query->selectOneByFieldNameInnerjoinOnfield(
                                        'users', 
                                        'roles', 
                                        'id_role', 
                                        'email', 
                                        $fields['email']
                                    )                            
                        ) {                                
                            if(password_verify($fields['password'], $result['password'])) {	
                            	session_regenerate_id();
                            												
                                $_SESSION['id_user']    = $result['id'];						
                                $_SESSION['user_name']  = $result['user_name'];
                                $_SESSION['role']       = $result['role'];												
                                                                                                   
                                header("Location: /home");						
                            }
                            else {
                                $twig_variables = array_merge($twig_variables, [
                                    'error_message' =>  'Please test your credentials', 
                                    'fields'        =>  $fields,
                                ]);
                            }                                                               
                        }
                        else {
                            $twig_variables = array_merge($twig_variables, [
                                'error_message' =>  'Please test your credentials', 
                                'fields'        =>  $fields,
                            ]);
                        }                           
                    }                        
                }
            }                                                                               

            $this->render('login/login_view.twig', $twig_variables);                                            
        }        
    }    
?>
